document.addEventListener('DOMContentLoaded', function() {
    // فۆرمی سێرچ
    const searchForm = document.querySelector('#searchForm');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const country = this.querySelector('[name="country"]').value;
            const category = this.querySelector('[name="category"]').value;
            
            if (!country && !category) {
                e.preventDefault();
                alert('تکایە وڵات یان کاتیگۆری هەڵبژێرە');
            }
        });
    }

    // فۆرمی زیادکردن لە ئەدمین پانێڵ
    const addForm = document.querySelector('#addExhibitionForm');
    if (addForm) {
        addForm.addEventListener('submit', function(e) {
            const startDate = new Date(this.querySelector('[name="start_date"]').value);
            const endDate = new Date(this.querySelector('[name="end_date"]').value);
            
            if (endDate < startDate) {
                e.preventDefault();
                alert('بەرواری کۆتایی نابێت پێش بەرواری دەستپێک بێت');
            }
        });
    }

    // سڕینەوەی پێشانگا
    const deleteButtons = document.querySelectorAll('.delete-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('دڵنیای لە سڕینەوەی ئەم پێشانگایە؟')) {
                e.preventDefault();
            }
        });
    });

    // پیشاندانی ناوی فایلی هەڵبژێردراو
    const imageInput = document.querySelector('input[type="file"]');
    if (imageInput) {
        imageInput.addEventListener('change', function() {
            const fileName = this.files[0]?.name;
            if (fileName) {
                const label = this.nextElementSibling;
                if (label) {
                    label.textContent = fileName;
                }
            }
        });
    }

    // پیشاندانی وێنەی هەڵبژێردراو پێش ئەپلۆد
    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.querySelector('#imagePreview');
                if (preview) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // ئینیمەیشن بۆ کارتەکان
    const cards = document.querySelectorAll('.exhibition-card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });

    // ئەکتیڤکردنی تۆڵتیپەکان
    const tooltips = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltips.forEach(tooltip => {
        new bootstrap.Tooltip(tooltip);
    });
});

// فەنکشنی مۆدال بۆ دەستکاریکردن
function openEditModal(id) {
    fetch(`get_exhibition.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            // پڕکردنەوەی فۆرمی دەستکاریکردن
            document.querySelector('#editForm [name="title"]').value = data.title;
            document.querySelector('#editForm [name="description"]').value = data.description;
            document.querySelector('#editForm [name="country_id"]').value = data.country_id;
            document.querySelector('#editForm [name="category_id"]').value = data.category_id;
            document.querySelector('#editForm [name="start_date"]').value = data.start_date;
            document.querySelector('#editForm [name="end_date"]').value = data.end_date;
            document.querySelector('#editForm [name="venue"]').value = data.venue;
            document.querySelector('#editForm [name="website"]').value = data.website;
            
            // پیشاندانی مۆدال
            const modal = new bootstrap.Modal(document.querySelector('#editModal'));
            modal.show();
        })
        .catch(error => {
            console.error('Error:', error);
            alert('هەڵەیەک ڕوویدا');
        });
}


// لە main.js زیاد بکە
function validateForm(form) {
    const title = form.querySelector('[name="title"]').value;
    const startDate = form.querySelector('[name="start_date"]').value;
    const endDate = form.querySelector('[name="end_date"]').value;
    const image = form.querySelector('[name="image"]').files[0];

    if (title.length < 3) {
        alert('ناونیشان دەبێت لە 3 پیت زیاتر بێت');
        return false;
    }

    if (new Date(endDate) < new Date(startDate)) {
        alert('بەرواری کۆتایی نابێت پێش بەرواری دەستپێک بێت');
        return false;
    }

    if (image && !['image/jpeg', 'image/png'].includes(image.type)) {
        alert('تەنها وێنەی JPG و PNG قبوڵ دەکرێت');
        return false;
    }

    return true;
}

document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', function(e) {
        if (!validateForm(this)) {
            e.preventDefault();
        }
    });
});


// لە main.js زیاد بکە
function searchExhibitions(formData) {
    const searchParams = new URLSearchParams(formData);
    
    fetch(`search.php?${searchParams}`)
        .then(response => response.json())
        .then(data => {
            const container = document.querySelector('#exhibitionsList');
            container.innerHTML = '';
            
            data.forEach(exhibition => {
                container.innerHTML += `
                    <div class="col-md-4 mb-4">
                        <div class="exhibition-card">
                            <img src="${exhibition.image}" class="card-img-top">
                            <div class="card-body">
                                <h5>${exhibition.title}</h5>
                                <p>${exhibition.description}</p>
                            </div>
                        </div>
                    </div>
                `;
            });
        });
}

document.querySelector('#searchForm').addEventListener('submit', function(e) {
    e.preventDefault();
    searchExhibitions(new FormData(this));
});

// Media dropdown - hover functionality with click prevention
document.addEventListener('DOMContentLoaded', function() {
    const mediaDropdown = document.querySelector('#mediaDropdown');
    if (mediaDropdown) {
        // Prevent default click behavior to enable hover-only
        mediaDropdown.addEventListener('click', function(e) {
            e.preventDefault();
            return false;
        });
        
        // Remove Bootstrap data attributes to prevent click functionality
        mediaDropdown.removeAttribute('data-bs-toggle');
        mediaDropdown.removeAttribute('aria-expanded');
    }
});