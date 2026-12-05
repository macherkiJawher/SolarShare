import './bootstrap';
import 'bootstrap';

const equipmentImageInput = document.querySelector('[data-equipment-image-input]');
const equipmentImagePreview = document.querySelector('[data-equipment-image-preview]');

if (equipmentImageInput instanceof HTMLInputElement && equipmentImagePreview instanceof HTMLImageElement) {
    let previewUrl = null;

    equipmentImageInput.addEventListener('change', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }

        const image = equipmentImageInput.files?.[0];
        if (!image) {
            equipmentImagePreview.src = equipmentImagePreview.dataset.defaultSrc;
            return;
        }

        previewUrl = URL.createObjectURL(image);
        equipmentImagePreview.src = previewUrl;
    });

    equipmentImagePreview.addEventListener('load', () => {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
    });
}
