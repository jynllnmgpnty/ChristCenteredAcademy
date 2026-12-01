<?php

namespace App\Console\Commands;

use App\Services\Analytics\ML\EnrollmentModelTrainer;
use Illuminate\Console\Command;
use Throwable;

class TrainEnrollmentModelCommand extends Command
{
    protected $signature = 'analytics:train-enrollment {--activate : Activate the validated model after training}';

    protected $description = 'Train and validate the Rubix ML enrollment forecasting model';

    public function handle(EnrollmentModelTrainer $trainer): int
    {
        try {
            $model = $trainer->train();
            if ($this->option('activate')) {
                $trainer->activate($model);
            }

            $this->table(
                ['Version', 'Status', 'Training rows', 'Validation rows', 'MAE', 'RMSE', 'MAPE'],
                [[
                    $model->model_version,
                    $model->status,
                    $model->training_rows,
                    $model->validation_rows,
                    $model->validation_mae,
                    $model->validation_rmse,
                    $model->validation_mape . '%',
                ]]
            );

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
