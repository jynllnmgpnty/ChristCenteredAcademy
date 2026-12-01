<?php

namespace Tests\Feature\Admin;

use App\Models\AnalyticsModel;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Analytics\ML\EnrollmentModelTrainer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MlModelRegistryDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name'              => 'Super Administrator',
            'first_name'        => 'Super',
            'last_name'         => 'Admin',
            'email'             => 'superadmin@example.com',
            'password'          => bcrypt('Password123!'),
            'role'              => 'admin',
            'admin_role'        => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active'         => true,
        ]);
    }

    private function createStaffAdmin(array $permissions = []): User
    {
        return User::create([
            'name'              => 'Staff Member',
            'first_name'        => 'Staff',
            'last_name'         => 'Member',
            'email'             => 'staff@example.com',
            'password'          => bcrypt('Password123!'),
            'role'              => 'admin',
            'admin_role'        => 'staff',
            'admin_permissions' => $permissions,
            'is_active'         => true,
        ]);
    }

    private function createModelRecord(string $version = 'v20261016-test', string $status = 'validated'): AnalyticsModel
    {
        $relPath = "analytics/models/{$version}.rbx";
        $fullPath = storage_path('app/' . $relPath);

        File::ensureDirectoryExists(dirname($fullPath));
        File::put($fullPath, 'DUMMY_SERIALIZED_RUBIX_MODEL_CONTENT');

        return AnalyticsModel::create([
            'model_type'      => EnrollmentModelTrainer::MODEL_TYPE,
            'model_version'   => $version,
            'algorithm'       => 'Rubix ML Ridge Regression (Cohort Progression Survival Model)',
            'file_path'       => $relPath,
            'training_rows'   => 50,
            'validation_rows' => 10,
            'validation_mae'  => 1.25,
            'validation_rmse' => 1.85,
            'validation_mape' => 3.45,
            'status'          => $status,
            'metadata'        => ['feature_order' => ['feeder_enrollment', 'growth_trend']],
            'trained_at'      => now(),
        ]);
    }

    public function test_super_admin_can_delete_ml_model_artifact_and_file_from_disk(): void
    {
        $admin = $this->createSuperAdmin();
        $model = $this->createModelRecord('v20261016-superseded', 'superseded');
        $fullPath = storage_path('app/' . $model->file_path);

        $this->assertFileExists($fullPath);
        $this->assertDatabaseHas('analytics_models', ['id' => $model->id]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.analytics.enrollment-history.models.destroy', $model));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Database record deleted
        $this->assertDatabaseMissing('analytics_models', ['id' => $model->id]);

        // File deleted from disk
        $this->assertFileDoesNotExist($fullPath);

        // Audit log recorded
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ANALYTICS_MODEL_DELETE',
        ]);
    }

    public function test_super_admin_can_delete_active_model_with_warning_notice(): void
    {
        $admin = $this->createSuperAdmin();
        $model = $this->createModelRecord('v20261016-active', 'active');
        $fullPath = storage_path('app/' . $model->file_path);

        $this->assertFileExists($fullPath);

        $response = $this->actingAs($admin)
            ->delete(route('admin.analytics.enrollment-history.models.destroy', $model));

        $response->assertRedirect();
        $response->assertSessionHas('success', function ($msg) {
            return str_contains($msg, 'was active in production');
        });

        $this->assertDatabaseMissing('analytics_models', ['id' => $model->id]);
        $this->assertFileDoesNotExist($fullPath);
    }

    public function test_admin_can_delete_ml_model_via_ajax(): void
    {
        $staff = $this->createStaffAdmin(['analytics']);
        $model = $this->createModelRecord('v20261016-ajax', 'validated');

        $response = $this->actingAs($staff)
            ->deleteJson(route('admin.analytics.enrollment-history.models.destroy', $model));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'model_id' => $model->id,
        ]);

        $this->assertDatabaseMissing('analytics_models', ['id' => $model->id]);
    }

    public function test_staff_without_analytics_permission_cannot_delete_ml_model(): void
    {
        $staff = $this->createStaffAdmin(['students']); // No analytics permission
        $model = $this->createModelRecord('v20261016-forbidden', 'validated');
        $fullPath = storage_path('app/' . $model->file_path);

        // Web request: redirected to admin dashboard by AdminRbacMiddleware
        $response = $this->actingAs($staff)
            ->delete(route('admin.analytics.enrollment-history.models.destroy', $model));
        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('error');

        // JSON request: returns 403 Forbidden
        $jsonResponse = $this->actingAs($staff)
            ->deleteJson(route('admin.analytics.enrollment-history.models.destroy', $model));
        $jsonResponse->assertStatus(403);

        // Record and file still exist
        $this->assertDatabaseHas('analytics_models', ['id' => $model->id]);
        $this->assertFileExists($fullPath);

        // Clean up file
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    public function test_rubix_ml_registry_renders_delete_button_and_modal(): void
    {
        $admin = $this->createSuperAdmin();
        $model = $this->createModelRecord('v20261016-render-test', 'validated');

        $response = $this->actingAs($admin)
            ->get(route('admin.analytics.enrollment-history'));

        $response->assertStatus(200);
        $response->assertSee('Rubix ML Model Registry');
        $response->assertSee('btn-delete-ml-model');
        $response->assertSee('deleteMlModelModal');
        $response->assertSee('v20261016-render-test');

        // Clean up file
        $fullPath = storage_path('app/' . $model->file_path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
