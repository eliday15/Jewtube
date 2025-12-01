@extends('layouts.admin')

@section('title', 'Course Details')

@section('content')
    @if (session('success'))
        <div class="col-12">
            <div class="alert alert-success d-flex justify-content-between align-items-center">
                <!-- Texto alineado a la izquierda -->
                <span class="text-start">
                    {{ session('success') }}
                </span>
                <!-- Botón alineado a la derecha dentro del fondo verde -->
                <a href="/categories" class="btn btn-light btn-sm">Go back</a>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="col-12">
            <div class="alert alert-danger text-start">
                {{ session('error') }}
            </div>
        </div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold">Course Details</h1>
        <a href="/courses" class="btn btn-outline-secondary">Back</a>
    </div>

    <!-- Form to Edit Course -->
    <form action="{{ route('api.courses.update', $course->id) }}" method="POST"
        enctype="multipart/form-data" id="editCourseForm">
        @csrf

        <div class="modern-card">
            <div class="card-body-modern">
                <div class="mb-3">
                    <label for="title" class="form-label">Course Title</label>
                    <input type="text" name="title" id="title" class="form-control"
                        value="{{ $course->title }}" required maxlength="255">
                </div>

                <div class="mb-3">
                    <label for="price" class="form-label">Price</label>
                    <input type="number" name="price" id="price" class="form-control"
                        value="{{ $course->price }}" required min="0" step="0.01">
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Description (optional)</label>
                    <textarea name="description" id="description" class="form-control" rows="4">{{ $course->description }}</textarea>
                </div>

                <div class="mb-3">
                    <label for="trailer" class="form-label">Thumbnail</label>
                    <div class="d-flex align-items-center">
                        <button type="button" onclick="viewThumbnail('{{ $course['thumbnail_path'] }}')"
                            class="btn btn-outline-secondary me-3">View
                            Thumbnail</button>
                        <input type="file" name="thumbnail" id="thumbnail" class="form-control"
                            accept="image/*">
                    </div>
                    <small class="text-muted">Leave empty if you don't want to change the thumbnail.</small>
                </div>

                <div class="mb-3">
                    <label for="trailer" class="form-label">Inside Thumbnail</label>
                    <div class="d-flex align-items-center">
                        <button type="button" onclick="viewInsideThumbnail('{{ $course['inside_thumbnail_path'] }}')"
                            class="btn btn-outline-secondary me-3">View
                            Inside Thumbnail</button>
                        <input type="file" name="inside_thumbnail" id="inside_thumbnail" class="form-control"
                            accept="image/*">
                    </div>
                    <small class="text-muted">Leave empty if you don't want to change the inside thumbnail.</small>
                </div>

                <div class="mb-3">
                    <label for="trailer" class="form-label">Trailer</label>
                    <div class="d-flex align-items-center">
                        <button type="button" onclick="viewTrailer('{{ $course['trailer_path'] }}')"
                            class="btn btn-outline-secondary me-3">View
                            Trailer</button>
                        <input type="file" name="trailer" id="trailer" class="form-control"
                            accept="video/*">
                    </div>
                    <small class="text-muted">Leave empty if you don't want to change the trailer.</small>
                </div>

                <div class="mb-3">
                    <input type="hidden" name="category_id" id="category_id"
                        value="{{ $course->category_id }}">
                    <label for="categories" class="form-label">Select Categories</label>
                    <div id="categories" class="d-flex flex-wrap gap-3">
                        @foreach ($categories as $category)
                            <div class="checkbox-wrapper-16 mb-3">
                                <label class="checkbox-wrapper">
                                    <input type="checkbox" name="categories[]" class="checkbox-input"
                                        value="{{ $category['id'] }}"
                                        @if ($category['id'] == $course->category_id) checked @endif />
                                    <span class="checkbox-tile">
                                        <span class="checkbox-icon">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="192"
                                                height="192" fill="currentColor" viewBox="0 0 256 256">
                                                <rect width="256" height="256" fill="none"></rect>
                                                <polygon points="72 40 184 40 240 104 128 224 16 104 72 40"
                                                    fill="none" stroke="currentColor" stroke-linecap="round"
                                                    stroke-linejoin="round" stroke-width="12"></polygon>
                                                <polygon
                                                    points="177.091 104 128 224 78.909 104 128 40 177.091 104"
                                                    fill="none" stroke="currentColor" stroke-linecap="round"
                                                    stroke-linejoin="round" stroke-width="12"></polygon>
                                                <line x1="16" y1="104" x2="240"
                                                    y2="104" fill="none" stroke="currentColor"
                                                    stroke-linecap="round" stroke-linejoin="round"
                                                    stroke-width="12"></line>
                                            </svg>
                                        </span>
                                        <span class="checkbox-label">{{ $category['name'] }}</span>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mb-3">
                    <label for="check-5" class="form-label">Published</label>
                    <div class="checkbox-wrapper-5">
                        <div class="check">
                            <input type="hidden" name="published" id="enabled-hidden" value="0">
                            <input id="check-5" name="published" type="checkbox" value="1"
                                {{ $course->published ? 'checked' : '' }}>
                            <label for="check-5"></label>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary-modern" id="saveButton" disabled>Save</button>
                </div>
            </div>
        </div>
    </form>

    <!-- Episodes Section -->
    <div class="mt-5">
        <h2 class="fw-bold">Episodes</h2>
        <div class="d-flex justify-content-end mb-3">
            <a href="/episodes/new/{{ $course->id }}" class="btn btn-success">+ Add Episode</a>
        </div>

        @if ($course->episodes->isEmpty())
            <div class="col-12">
                <div class="alert alert-warning text-center">No episodes found. Add a new episode to get
                    started!
                </div>
            </div>
        @endif

        <ul id="episode-list" class="list-group">
            @foreach ($course->orderedEpisodes() as $episode)
                <li class="list-group-item d-flex align-items-center mb-3" data-id="{{ $episode->id }}">
                    <!-- Rayitas para arrastrar -->
                    <span class="me-3 cursor-move">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                            fill="currentColor" class="bi bi-list" viewBox="0 0 16 16">
                            <path fill-rule="evenodd"
                                d="M2.5 12.5a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1h-10a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1h-10a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1h-10a.5.5 0 0 1-.5-.5z" />
                        </svg>
                    </span>

                    <!-- Número de episodio -->
                    <span class="episode-number fw-bold me-3"></span>

                    <!-- Imagen -->
                    <div class="col-md-2">
                        <img src="{{ $episode->image }}" class="img-fluid rounded" alt="Episode Image">
                    </div>

                    <!-- Información del episodio -->
                    <div class="flex-grow-1">
                        <h5 class="fw-bold mb-1">{{ $episode->title }}</h5>
                        <p class="text-muted mb-1">{{ $episode->description }}</p>
                    </div>

                    <!-- Botones -->
                    <div class="d-flex flex-column">
                        <div class="d-flex mb-2">
                            <a href="/episodes/{{ $episode->id }}"
                                class="btn btn-outline-secondary me-2 flex-grow-1">View Details</a>
                            <button type="button" onclick="viewEpisode('{{ $episode->video_path }}')"
                                class="btn btn-outline-primary flex-grow-1">View Episode</button>
                        </div>
                        <button type="button"
                            onclick="deleteEpisode('{{ route('api.episodes.delete', $episode->id) }}')"
                            class="btn btn-outline-danger w-100">Delete</button>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endsection

@push('styles')
    <style>
        .checkbox-wrapper-16 *,
        .checkbox-wrapper-16 *:after,
        .checkbox-wrapper-16 *:before {
            box-sizing: border-box;
        }

        .checkbox-wrapper-16 .checkbox-input {
            clip: rect(0 0 0 0);
            -webkit-clip-path: inset(100%);
            clip-path: inset(100%);
            height: 1px;
            overflow: hidden;
            position: absolute;
            white-space: nowrap;
            width: 1px;
        }

        .checkbox-wrapper-16 .checkbox-input:checked+.checkbox-tile {
            border-color: #2260ff;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
            color: #2260ff;
        }

        .checkbox-wrapper-16 .checkbox-input:checked+.checkbox-tile:before {
            transform: scale(1);
            opacity: 1;
            background-color: #2260ff;
            border-color: #2260ff;
        }

        .checkbox-wrapper-16 .checkbox-input:checked+.checkbox-tile .checkbox-icon,
        .checkbox-wrapper-16 .checkbox-input:checked+.checkbox-tile .checkbox-label {
            color: #2260ff;
        }

        .checkbox-wrapper-16 .checkbox-input:focus+.checkbox-tile {
            border-color: #2260ff;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1), 0 0 0 4px #b5c9fc;
        }

        .checkbox-wrapper-16 .checkbox-input:focus+.checkbox-tile:before {
            transform: scale(1);
            opacity: 1;
        }

        .checkbox-wrapper-16 .checkbox-tile {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 7rem;
            min-height: 7rem;
            border-radius: 0.5rem;
            border: 2px solid #b5bfd9;
            background-color: #fff;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
            transition: 0.15s ease;
            cursor: pointer;
            position: relative;
        }

        .checkbox-wrapper-16 .checkbox-tile:before {
            content: "";
            position: absolute;
            display: block;
            width: 1.25rem;
            height: 1.25rem;
            border: 2px solid #b5bfd9;
            background-color: #fff;
            border-radius: 50%;
            top: 0.25rem;
            left: 0.25rem;
            opacity: 0;
            transform: scale(0);
            transition: 0.25s ease;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='192' height='192' fill='%23FFFFFF' viewBox='0 0 256 256'%3E%3Crect width='256' height='256' fill='none'%3E%3C/rect%3E%3Cpolyline points='216 72.005 104 184 48 128.005' fill='none' stroke='%23FFFFFF' stroke-linecap='round' stroke-linejoin='round' stroke-width='32'%3E%3C/polyline%3E%3C/svg%3E");
            background-size: 12px;
            background-repeat: no-repeat;
            background-position: 50% 50%;
        }

        .checkbox-wrapper-16 .checkbox-tile:hover {
            border-color: #2260ff;
        }

        .checkbox-wrapper-16 .checkbox-tile:hover:before {
            transform: scale(1);
            opacity: 1;
        }

        .checkbox-wrapper-16 .checkbox-icon {
            transition: 0.375s ease;
            color: #494949;
        }

        .checkbox-wrapper-16 .checkbox-icon svg {
            width: 3rem;
            height: 3rem;
        }

        .checkbox-wrapper-16 .checkbox-label {
            color: #707070;
            transition: 0.375s ease;
            text-align: center;
        }

        .checkbox-wrapper-5 .check {
            --size: 40px;

            position: relative;
            background: linear-gradient(90deg, #f19af3, #f099b5);
            line-height: 0;
            perspective: 400px;
            font-size: var(--size);
        }

        .checkbox-wrapper-5 .check input[type="checkbox"],
        .checkbox-wrapper-5 .check label,
        .checkbox-wrapper-5 .check label::before,
        .checkbox-wrapper-5 .check label::after,
        .checkbox-wrapper-5 .check {
            appearance: none;
            display: inline-block;
            border-radius: var(--size);
            border: 0;
            transition: .35s ease-in-out;
            box-sizing: border-box;
            cursor: pointer;
        }

        .checkbox-wrapper-5 .check label {
            width: calc(2.2 * var(--size));
            height: var(--size);
            background: #d7d7d7;
            overflow: hidden;
        }

        .checkbox-wrapper-5 .check input[type="checkbox"] {
            position: absolute;
            z-index: 1;
            width: calc(.8 * var(--size));
            height: calc(.8 * var(--size));
            top: calc(.1 * var(--size));
            left: calc(.1 * var(--size));
            background: linear-gradient(45deg, #dedede, #ffffff);
            box-shadow: 0 6px 7px rgba(0, 0, 0, 0.3);
            outline: none;
            margin: 0;
        }

        .checkbox-wrapper-5 .check input[type="checkbox"]:checked {
            left: calc(1.3 * var(--size));
        }

        .checkbox-wrapper-5 .check input[type="checkbox"]:checked+label {
            background: transparent;
        }

        .checkbox-wrapper-5 .check label::before,
        .checkbox-wrapper-5 .check label::after {
            content: "· ·";
            position: absolute;
            overflow: hidden;
            left: calc(.15 * var(--size));
            top: calc(.5 * var(--size));
            height: var(--size);
            letter-spacing: calc(-0.04 * var(--size));
            color: #9b9b9b;
            font-family: "Times New Roman", serif;
            z-index: 2;
            font-size: calc(.6 * var(--size));
            border-radius: 0;
            transform-origin: 0 0 calc(-0.5 * var(--size));
            backface-visibility: hidden;
        }

        .checkbox-wrapper-5 .check label::after {
            content: "●";
            top: calc(.65 * var(--size));
            left: calc(.2 * var(--size));
            height: calc(.1 * var(--size));
            width: calc(.35 * var(--size));
            font-size: calc(.2 * var(--size));
            transform-origin: 0 0 calc(-0.4 * var(--size));
        }

        .checkbox-wrapper-5 .check input[type="checkbox"]:checked+label::before,
        .checkbox-wrapper-5 .check input[type="checkbox"]:checked+label::after {
            left: calc(1.55 * var(--size));
            top: calc(.4 * var(--size));
            line-height: calc(.1 * var(--size));
            transform: rotateY(360deg);
        }

        .checkbox-wrapper-5 .check input[type="checkbox"]:checked+label::after {
            height: calc(.16 * var(--size));
            top: calc(.55 * var(--size));
            left: calc(1.6 * var(--size));
            font-size: calc(.6 * var(--size));
            line-height: 0;
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkboxes = document.querySelectorAll('input[name="categories[]"]');
            const categoryIdInput = document.getElementById('category_id');

            // Actualización dinámica del campo oculto category_id
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    console.log(this.checked);
                    if (this.checked) {
                        // Deseleccionar todas las demás categorías
                        checkboxes.forEach(cb => {
                            if (cb !== this) {
                                cb.checked = false;
                            }
                        });

                        // Actualizar el valor del campo oculto
                        categoryIdInput.value = this.value;
                    } else {
                        // Si se deselecciona, limpiar el campo oculto
                        categoryIdInput.value = '';
                    }
                });
            });

            const form = document.getElementById('editCourseForm');
            const trailerInput = document.getElementById('trailer');
            const saveButton = document.getElementById('saveButton');
            const originalData = {
                title: "{{ $course->title }}",
                price: "{{ $course->price }}",
                description: "{{ $course->description }}",
                published: "{{ $course->published }}"
            };

            form.addEventListener('input', function() {
                const currentData = {
                    title: form.title.value,
                    price: form.price.value,
                    description: form.description.value,
                    published: form.published.checked
                };
                const trailer = form.trailer.files[0];

                saveButton.disabled = JSON.stringify(originalData) === JSON.stringify(currentData) && !
                    trailer;
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();

                const isAnyChecked = Array.from(checkboxes).some(checkbox => checkbox.checked);
                if (!isAnyChecked) {
                    Swal.fire({
                        icon: 'error',
                        title: 'No category selected',
                        text: 'Please select at least one category before submitting.',
                        confirmButtonText: 'OK',
                    });
                    return;
                }

                const formData = new FormData(form);

                // Subir el archivo con AJAX usando XMLHttpRequest
                const xhr = new XMLHttpRequest();
                xhr.open('POST', form.action, true);

                // Mostrar la barra de progreso dentro de un Swal
                let percent = 0;
                const trailer = form.trailer.files[0];

                if (trailer) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Uploading...',
                        html: `
            <p>Uploading <span id="percent">0%</span></p>
            <div class="progress">
                <div id="progress-bar" class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
        `,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                }

                // Monitorizar el progreso de la carga
                xhr.upload.addEventListener('progress', function(e) {
                    if (trailer && e.lengthComputable) {
                        percent = (e.loaded / e.total) * 100;
                        // Actualizar la barra de progreso y el texto
                        document.getElementById('progress-bar').style.width = percent + '%';
                        document.getElementById('percent').textContent = Math.round(percent) + '%';
                    }
                });

                // Manejo de la respuesta
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Course Saved Successfully',
                            text: 'The course has been saved.',
                        }).then(() => {
                            window.location.reload();
                        });
                        form.reset(); // Resetear el formulario
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'There was an issue uploading the course.',
                        });
                    }
                };

                xhr.send(formData); // Enviar el formulario con los datos
            });
        });

        function viewThumbnail(thumbnailPath) {
            // Realizar una solicitud POST a la ruta para generar el enlace del trailer
            fetch('{{ route('api.courses.generateThumbnailUrl') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        thumbnail_path: thumbnailPath // El path del trailer que se enviará al servidor
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.url) {
                        // Abrir el enlace del trailer en una nueva pestaña
                        window.open(data.url, '_blank');
                    } else {
                        console.error('No se recibió una URL válida:', data);
                    }
                })
                .catch(error => {
                    console.error('Error al generar el enlace del trailer:', error);
                });
        }

        function viewInsideThumbnail(insideThumbnailPath) {
            // Realizar una solicitud POST a la ruta para generar el enlace del trailer
            fetch('{{ route('api.courses.generateInsideThumbnailUrl') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        inside_thumbnail_path: insideThumbnailPath
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.url) {
                        // Abrir el enlace del trailer en una nueva pestaña
                        window.open(data.url, '_blank');
                    } else {
                        console.error('No se recibió una URL válida:', data);
                    }
                })
                .catch(error => {
                    console.error('Error al generar el enlace del trailer:', error);
                });
        }

        function viewTrailer(trailerPath) {
            // Realizar una solicitud POST a la ruta para generar el enlace del trailer
            fetch('{{ route('api.courses.generateTrailerUrl') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        trailer_path: trailerPath // El path del trailer que se enviará al servidor
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.url) {
                        // Abrir el enlace del trailer en una nueva pestaña
                        window.open(data.url, '_blank');
                    } else {
                        console.error('No se recibió una URL válida:', data);
                    }
                })
                .catch(error => {
                    console.error('Error al generar el enlace del trailer:', error);
                });
        }

        // Initialize SortableJS
        // Inicializar SortableJS
        const episodeList = document.getElementById('episode-list');
        new Sortable(episodeList, {
            animation: 150,
            handle: '.cursor-move', // Usar las rayitas para arrastrar
            onEnd: async function(evt) {
                // Check that the order has changed
                if (evt.oldIndex === evt.newIndex) {
                    return;
                }

                updateEpisodeNumbers();

                const episodeIds = Array.from(episodeList.children).map(item => item.dataset.id);

                // Enviar el nuevo orden al servidor
                try {
                    const response = await fetch('{{ route('api.episodes.updateOrder', $course->id) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            episode_order: episodeIds
                        })
                    });

                    const result = await response.json();
                    if (result.success) {} else {}
                } catch (error) {
                    console.error('Error:', error);
                    alert('An error occurred while updating the order.');
                }
            }
        });

        // Función para actualizar los números de episodio
        function updateEpisodeNumbers() {
            const episodes = Array.from(episodeList.children);
            episodes.forEach((episode, index) => {
                const episodeNumberElement = episode.querySelector('.episode-number');
                if (episodeNumberElement) {
                    episodeNumberElement.textContent = index + 1;
                }
            });
        }

        // Llamar a la función al cargar la página para asegurar números correctos
        updateEpisodeNumbers();

        function viewEpisode(episodePath) {
            // Realizar una solicitud POST a la ruta para generar el enlace del trailer
            fetch('{{ route('api.episodes.generateEpisodeUrl') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        episode_path: episodePath
                    })
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.url) {
                        // Abrir el enlace del trailer en una nueva pestaña
                        window.open(data.url, '_blank');
                    } else {
                        console.error('No se recibió una URL válida:', data);
                    }
                })
                .catch(error => {
                    console.error('Error al generar el enlace del trailer:', error);
                });
        }

        function deleteEpisode(url) {
            Swal.fire({
                title: 'Confirm Delete',
                text: 'Are you sure you want to delete this episode?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    }).then(response => {
                        if (response.ok) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: 'Episode deleted successfully.'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'An error occurred while deleting the episode.'
                            });
                        }
                    });
                }
            });
        }
    </script>
@endpush