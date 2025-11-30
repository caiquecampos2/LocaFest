document.addEventListener('DOMContentLoaded', function() {
    for (let i = 1; i <= 4; i++) {
        const uploadBox = document.getElementById(`upload-box-${i}`);
        const fileInput = document.getElementById(`imageUpload${i}`);
        const previewImg = uploadBox.querySelector('img');
        const removeBtn = uploadBox.querySelector('.remove-image');

        // Selecionar arquivo
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    uploadBox.classList.add('has-image');
                }
                reader.readAsDataURL(file);
            }
        });

        // Remover imagem
        removeBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            fileInput.value = '';
            previewImg.src = '';
            uploadBox.classList.remove('has-image');
        });

        // Drag and drop
        uploadBox.addEventListener('dragover', function(e) {
            e.preventDefault();
            uploadBox.style.borderColor = '#007bff';
        });

        uploadBox.addEventListener('dragleave', function(e) {
            e.preventDefault();
            uploadBox.style.borderColor = '#ccc';
        });

        uploadBox.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadBox.style.borderColor = '#ccc';
            const file = e.dataTransfer.files[0];
            if (file && file.type.startsWith('image/')) {
                fileInput.files = e.dataTransfer.files;
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    uploadBox.classList.add('has-image');
                }
                reader.readAsDataURL(file);
            }
        });
    }
});
