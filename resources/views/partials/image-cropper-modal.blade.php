<!-- Cropper.js Embedded Core Styles: Guarantees 100% identical styling on production and localhost with zero dependency on web-server rewrite rules or CDN availability -->
<style id="cropper-core-styles">
.cropper-container{direction:ltr;font-size:0;line-height:0;position:relative;-ms-touch-action:none;touch-action:none;-webkit-user-select:none;-moz-user-select:none;-ms-user-select:none;user-select:none}.cropper-container img{-webkit-backface-visibility:hidden;backface-visibility:hidden;display:block;height:100%;image-orientation:0deg;max-height:none!important;max-width:none!important;min-height:0!important;min-width:0!important;width:100%}.cropper-canvas,.cropper-crop-box,.cropper-drag-box,.cropper-modal,.cropper-wrap-box{bottom:0;left:0;position:absolute;right:0;top:0}.cropper-canvas,.cropper-wrap-box{overflow:hidden}.cropper-drag-box{background-color:#fff;opacity:0}.cropper-modal{background-color:#000;opacity:.5}.cropper-view-box{display:block;height:100%;outline:1px solid #39f;outline-color:rgba(51,153,255,.75);overflow:hidden;width:100%}.cropper-dashed{border:0 dashed #eee;display:block;opacity:.5;position:absolute}.cropper-dashed.dashed-h{border-bottom-width:1px;border-top-width:1px;height:33.33333%;left:0;top:33.33333%;width:100%}.cropper-dashed.dashed-v{border-left-width:1px;border-right-width:1px;height:100%;left:33.33333%;top:0;width:33.33333%}.cropper-center{display:block;height:0;left:50%;opacity:.75;position:absolute;top:50%;width:0}.cropper-center:after,.cropper-center:before{background-color:#eee;content:" ";display:block;position:absolute}.cropper-center:before{height:1px;left:-3px;top:0;width:7px}.cropper-center:after{height:7px;left:0;top:-3px;width:1px}.cropper-face,.cropper-line,.cropper-point{display:block;height:100%;opacity:.1;position:absolute;width:100%}.cropper-face{background-color:#fff;left:0;top:0}.cropper-line{background-color:#39f}.cropper-line.line-e{cursor:ew-resize;right:-3px;top:0;width:5px}.cropper-line.line-n{cursor:ns-resize;height:5px;left:0;top:-3px}.cropper-line.line-w{cursor:ew-resize;left:-3px;top:0;width:5px}.cropper-line.line-s{bottom:-3px;cursor:ns-resize;height:5px;left:0}.cropper-point{background-color:#39f;height:5px;opacity:.75;width:5px}.cropper-point.point-e{cursor:ew-resize;margin-top:-3px;right:-3px;top:50%}.cropper-point.point-n{cursor:ns-resize;left:50%;margin-left:-3px;top:-3px}.cropper-point.point-w{cursor:ew-resize;left:-3px;margin-top:-3px;top:50%}.cropper-point.point-s{bottom:-3px;cursor:s-resize;left:50%;margin-left:-3px}.cropper-point.point-ne{cursor:nesw-resize;right:-3px;top:-3px}.cropper-point.point-nw{cursor:nwse-resize;left:-3px;top:-3px}.cropper-point.point-sw{bottom:-3px;cursor:nesw-resize;left:-3px}.cropper-point.point-se{bottom:-3px;cursor:nwse-resize;height:20px;opacity:1;right:-3px;width:20px}@media (min-width:768px){.cropper-point.point-se{height:15px;width:15px}}@media (min-width:992px){.cropper-point.point-se{height:10px;width:10px}}@media (min-width:1200px){.cropper-point.point-se{height:5px;opacity:.75;width:5px}}.cropper-point.point-se:before{background-color:#39f;bottom:-50%;content:" ";display:block;height:200%;opacity:0;position:absolute;right:-50%;width:200%}.cropper-invisible{opacity:0}.cropper-bg{background-image:url("data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABAAAAAQAQMAAAAlPW0iAAAAA3NCSVQICAjb4U/gAAAABlBMVEXMzMz////TjRV2AAAACXBIWXMAAArrAAAK6wGCiw1aAAAAHHRFWHRTb2Z0d2FyZQBBZG9iZSBGaXJld29ya3MgQ1M26LyyjAAAABFJREFUCJlj+M/AgBVhF/0PAH6/D/HkDxOGAAAAAElFTkSuQmCC")}.cropper-hide{display:block;height:0;position:absolute;width:0}.cropper-hidden{display:none!important}.cropper-move{cursor:move}.cropper-crop{cursor:crosshair}.cropper-disabled .cropper-drag-box,.cropper-disabled .cropper-face,.cropper-disabled .cropper-line,.cropper-disabled .cropper-point{cursor:not-allowed}
</style>

<!-- Cropper.js JavaScript Loader with Resilient Fallback -->
<script src="{{ asset('js/vendor/cropperjs/cropper.min.js') }}"></script>
<script>
    if (typeof Cropper === 'undefined') {
        const fallbackScript = document.createElement('script');
        fallbackScript.src = "{{ asset('vendor/cropperjs/cropper.min.js') }}";
        fallbackScript.onerror = function() {
            const cdnScript = document.createElement('script');
            cdnScript.src = "https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.js";
            document.head.appendChild(cdnScript);
        };
        document.head.appendChild(fallbackScript);
    }
</script>

<!-- Image Cropper Modal -->
<div id="imageCropModal" style="display: none; position: fixed; inset: 0; z-index: 99999; background: rgba(7, 9, 90, 0.75); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; width: 100%; max-width: 580px; border-radius: 20px; box-shadow: 0 25px 60px -15px rgba(7, 9, 90, 0.4); overflow: hidden; display: flex; flex-direction: column; animation: cropModalPop 0.22s ease-out;">
        
        <!-- Modal Header -->
        <div style="padding: 16px 20px; background: #ffffff; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 36px; height: 36px; border-radius: 10px; background: #eef2ff; color: #07095a; display: flex; align-items: center; justify-content: center;">
                    <i data-lucide="crop" style="width: 20px; height: 20px;"></i>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 1.05rem; font-weight: 800; color: #07095a; line-height: 1.2;">Crop Profile Photo</h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.75rem; color: #64748b;">Position and frame your photo. Square 1:1 ratio is automatically maintained.</p>
                </div>
            </div>
            <button type="button" id="btnCropClose" style="background: transparent; border: none; width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #94a3b8; cursor: pointer; transition: all 0.15s;" onmouseover="this.style.background='#f1f5f9'; this.style.color='#0f172a';" onmouseout="this.style.background='transparent'; this.style.color='#94a3b8';">
                <i data-lucide="x" style="width: 20px; height: 20px;"></i>
            </button>
        </div>

        <!-- Modal Body / Cropper Workspace -->
        <div style="padding: 16px 20px 10px 20px; background: #f8fafc;">
            <div id="cropperWorkspaceContainer" style="width: 100%; height: 340px; background: #0f172a; border-radius: 14px; overflow: hidden; position: relative; box-shadow: inset 0 2px 8px rgba(0,0,0,0.3);">
                <img id="cropperTargetImage" src="#" alt="Crop target" style="display: block; max-width: 100%;">

                <!-- Real-time Circular Avatar Preview -->
                <div style="position: absolute; bottom: 12px; right: 12px; display: flex; flex-direction: column; align-items: center; pointer-events: none; z-index: 10;">
                    <div id="cropperCirclePreview" style="width: 68px; height: 68px; border-radius: 50%; border: 3px solid #ffde1b; box-shadow: 0 4px 14px rgba(0,0,0,0.5); overflow: hidden; background: #1e293b;"></div>
                    <span style="margin-top: 4px; font-size: 0.65rem; font-weight: 800; color: #ffffff; text-shadow: 0 1px 3px rgba(0,0,0,0.8); letter-spacing: 0.05em;">AVATAR</span>
                </div>
            </div>

            <!-- Toolbar Controls -->
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 12px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 6px;">
                    <button type="button" id="btnCropZoomIn" title="Zoom In" class="crop-tool-btn">
                        <i data-lucide="zoom-in" style="width: 16px; height: 16px;"></i>
                    </button>
                    <button type="button" id="btnCropZoomOut" title="Zoom Out" class="crop-tool-btn">
                        <i data-lucide="zoom-out" style="width: 16px; height: 16px;"></i>
                    </button>
                    <div style="width: 1px; height: 20px; background: #cbd5e1; margin: 0 4px;"></div>
                    <button type="button" id="btnCropRotateLeft" title="Rotate Counter-Clockwise (90°)" class="crop-tool-btn">
                        <i data-lucide="rotate-ccw" style="width: 16px; height: 16px;"></i>
                    </button>
                    <button type="button" id="btnCropRotateRight" title="Rotate Clockwise (90°)" class="crop-tool-btn">
                        <i data-lucide="rotate-cw" style="width: 16px; height: 16px;"></i>
                    </button>
                    <button type="button" id="btnCropFlipH" title="Flip Horizontally" class="crop-tool-btn">
                        <i data-lucide="flip-horizontal" style="width: 16px; height: 16px;"></i>
                    </button>
                </div>
                <button type="button" id="btnCropReset" class="btn btn-outline btn-sm" style="font-size: 0.76rem; padding: 5px 10px; display: inline-flex; align-items: center; gap: 4px; font-weight: 700;">
                    <i data-lucide="refresh-cw" style="width: 13px; height: 13px;"></i> Reset
                </button>
            </div>
        </div>

        <!-- Modal Footer -->
        <div style="padding: 14px 20px; background: #ffffff; border-top: 1px solid #f1f5f9; display: flex; align-items: center; justify-content: flex-end; gap: 10px;">
            <button type="button" id="btnCropCancel" class="btn btn-outline btn-sm" style="padding: 8px 16px; font-weight: 700; font-size: 0.84rem;">
                Cancel
            </button>
            <button type="button" id="btnCropApply" class="btn btn-gold btn-sm" style="padding: 8px 18px; font-weight: 800; font-size: 0.84rem; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 4px 14px rgba(255, 222, 27, 0.35);">
                <i data-lucide="check" style="width: 16px; height: 16px;"></i> Apply & Save Crop
            </button>
        </div>
    </div>
</div>

<style>
@keyframes cropModalPop {
    from { opacity: 0; transform: scale(0.95) translateY(8px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}

.crop-tool-btn {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #07095a;
    cursor: pointer;
    transition: all 0.15s ease;
    padding: 0;
}
.crop-tool-btn:hover {
    background: #eef2ff;
    border-color: #94a3b8;
    color: #143a91;
}

.cropper-view-box,
.cropper-face {
    border-radius: 8px;
}
</style>

<script>
window.initAvatarCropper = function(config) {
    const avatarInput = config.avatarInput;
    const avatarBase64Input = config.avatarBase64Input;
    const previewImg = config.previewImg;
    const defaultPlaceholder = config.defaultPlaceholder;
    const btnChoose = config.btnChoose;
    const btnRecrop = config.btnRecrop;
    const btnClear = config.btnClear;
    const btnRemove = config.btnRemove;
    const removeAvatarInput = config.removeAvatarInput;
    const removedBadge = config.removedBadge;

    const modal = document.getElementById('imageCropModal');
    const targetImage = document.getElementById('cropperTargetImage');
    const btnClose = document.getElementById('btnCropClose');
    const btnCancel = document.getElementById('btnCropCancel');
    const btnApply = document.getElementById('btnCropApply');

    const btnZoomIn = document.getElementById('btnCropZoomIn');
    const btnZoomOut = document.getElementById('btnCropZoomOut');
    const btnRotateLeft = document.getElementById('btnCropRotateLeft');
    const btnRotateRight = document.getElementById('btnCropRotateRight');
    const btnFlipH = document.getElementById('btnCropFlipH');
    const btnReset = document.getElementById('btnCropReset');

    let cropperInstance = null;
    let currentRawDataUrl = null;
    let flipHState = 1;

    function openModal(dataUrl) {
        if (!dataUrl) return;

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';

        if (cropperInstance) {
            cropperInstance.destroy();
            cropperInstance = null;
        }

        flipHState = 1;

        function startCropper() {
            if (cropperInstance) {
                cropperInstance.destroy();
                cropperInstance = null;
            }
            if (typeof Cropper === 'undefined') {
                console.warn('Cropper.js library still loading...');
                setTimeout(startCropper, 100);
                return;
            }
            cropperInstance = new Cropper(targetImage, {
                aspectRatio: 1,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.9,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
                preview: '#cropperCirclePreview',
            });
            if (window.lucide) {
                window.lucide.createIcons();
            }
        }

        targetImage.onload = startCropper;
        targetImage.src = dataUrl;

        // If image was already loaded / cached in browser memory
        if (targetImage.complete && targetImage.naturalWidth > 0) {
            startCropper();
        }
    }

    function closeModal() {
        modal.style.display = 'none';
        document.body.style.overflow = '';
        if (cropperInstance) {
            cropperInstance.destroy();
            cropperInstance = null;
        }
    }

    // Trigger file chooser
    if (btnChoose && avatarInput) {
        btnChoose.addEventListener('click', () => avatarInput.click());
    }

    // When file is picked
    if (avatarInput) {
        avatarInput.addEventListener('change', function() {
            const file = this.files[0];
            if (!file) return;

            if (file.size > 5 * 1024 * 1024) {
                alert('The selected image is larger than 5MB. Please choose a smaller file.');
                this.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                currentRawDataUrl = e.target.result;
                openModal(currentRawDataUrl);
            };
            reader.readAsDataURL(file);
        });
    }

    // Recrop button
    if (btnRecrop) {
        btnRecrop.addEventListener('click', function() {
            if (currentRawDataUrl) {
                openModal(currentRawDataUrl);
            }
        });
    }

    // Toolbar controls
    if (btnZoomIn) btnZoomIn.onclick = () => cropperInstance && cropperInstance.zoom(0.1);
    if (btnZoomOut) btnZoomOut.onclick = () => cropperInstance && cropperInstance.zoom(-0.1);
    if (btnRotateLeft) btnRotateLeft.onclick = () => cropperInstance && cropperInstance.rotate(-90);
    if (btnRotateRight) btnRotateRight.onclick = () => cropperInstance && cropperInstance.rotate(90);
    if (btnFlipH) {
        btnFlipH.onclick = () => {
            if (!cropperInstance) return;
            flipHState = -flipHState;
            cropperInstance.scaleX(flipHState);
        };
    }
    if (btnReset) {
        btnReset.onclick = () => {
            if (!cropperInstance) return;
            flipHState = 1;
            cropperInstance.reset();
        };
    }

    if (btnClose) btnClose.onclick = closeModal;
    if (btnCancel) btnCancel.onclick = closeModal;

    // Apply crop
    if (btnApply) {
        btnApply.onclick = function() {
            if (!cropperInstance) return;

            const canvas = cropperInstance.getCroppedCanvas({
                width: 512,
                height: 512,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high',
            });

            if (!canvas) return;

            const croppedDataUrl = canvas.toDataURL('image/jpeg', 0.92);

            // Populate fallback hidden input
            if (avatarBase64Input) {
                avatarBase64Input.value = croppedDataUrl;
            }

            // Sync with File input using DataTransfer
            canvas.toBlob(function(blob) {
                if (blob && avatarInput) {
                    try {
                        const croppedFile = new File([blob], 'avatar.jpg', { type: 'image/jpeg', lastModified: Date.now() });
                        const dt = new DataTransfer();
                        dt.items.add(croppedFile);
                        avatarInput.files = dt.files;
                    } catch (e) {
                        console.warn('DataTransfer not supported:', e);
                    }
                }

                // Update UI preview
                if (previewImg) {
                    previewImg.src = croppedDataUrl;
                    previewImg.style.display = 'block';
                }
                if (defaultPlaceholder) defaultPlaceholder.style.display = 'none';
                if (btnClear) btnClear.style.display = 'inline-flex';
                if (btnRemove) btnRemove.style.display = 'inline-flex';
                if (btnRecrop) btnRecrop.style.display = 'inline-flex';
                if (removeAvatarInput) removeAvatarInput.value = '0';
                if (removedBadge) removedBadge.style.display = 'none';

                closeModal();
            }, 'image/jpeg', 0.92);
        };
    }

    // Clear photo (in create view)
    if (btnClear) {
        btnClear.addEventListener('click', function() {
            if (avatarInput) avatarInput.value = '';
            currentRawDataUrl = null;
            if (avatarBase64Input) avatarBase64Input.value = '';
            if (previewImg) {
                previewImg.src = '#';
                previewImg.style.display = 'none';
            }
            if (defaultPlaceholder) defaultPlaceholder.style.display = 'flex';
            btnClear.style.display = 'none';
            if (btnRecrop) btnRecrop.style.display = 'none';
        });
    }

    // Remove photo (in edit view)
    if (btnRemove) {
        btnRemove.addEventListener('click', function() {
            if (avatarInput) avatarInput.value = '';
            currentRawDataUrl = null;
            if (avatarBase64Input) avatarBase64Input.value = '';
            if (removeAvatarInput) removeAvatarInput.value = '1';
            if (previewImg) {
                previewImg.src = '#';
                previewImg.style.display = 'none';
            }
            if (defaultPlaceholder) defaultPlaceholder.style.display = 'flex';
            btnRemove.style.display = 'none';
            if (btnRecrop) btnRecrop.style.display = 'none';
            if (removedBadge) removedBadge.style.display = 'inline';
        });
    }
};
</script>
