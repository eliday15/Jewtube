@extends('layouts.admin')

@section('title', 'Courses')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Courses</h2>
        <a href="/courses/new" class="btn btn-primary-modern"><i class="bi bi-plus me-2"></i>Add New Course</a>
    </div>

    <!-- Search Bar -->
    <form method="GET" action="/courses" class="mb-4">
        <div class="input-group">
            <input type="text" name="search" class="form-control" placeholder="Search courses by title"
                value="{{ request('search') }}">
            <button type="submit" class="btn btn-outline-primary">Search</button>
        </div>
    </form>

    <!-- Courses List -->
    <div class="row">
        @forelse($courses as $course)
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="modern-card h-100">
                    @if($course['thumbnail_path'] ?? null)
                        @php
                            // Always use S3
                            $s3Service = app(\App\Services\Api\S3Service::class);
                            $thumbnailUrl = $s3Service->generateTemporaryUrl($course['thumbnail_path'], '1 hour');
                        @endphp
                        <img src="{{ $thumbnailUrl }}" 
                             alt="{{ $course['title'] }}" 
                             class="card-img-top"
                             style="height: 200px; object-fit: cover; border-radius: 12px 12px 0 0;"
                             onerror="this.onerror=null; this.style.display='none';">
                    @endif
                    <div class="card-body-modern d-flex flex-column">
                        <h5 class="fw-bold text-primary mb-3">{{ $course['title'] }}</h5>
                        <p class="text-muted mb-2">{{ $course['description'] ?? 'No description provided' }}</p>
                        <p class="mb-2"><strong>Price:</strong> ${{ $course['price'] }}</p>
                        <p class="mb-3"><strong>Episodes:</strong> {{ count($course['episodes']) }}</p>

                        <div class="row mb-2 mt-auto">
                            <div class="col">
                                <button type="button"
                                    onclick="viewTrailer('{{ $course['trailer_path'] }}')"
                                    class="btn btn-outline-secondary w-100">View
                                    Trailer</button>
                            </div>
                            <div class="col">
                                <a href="/courses/{{ $course['id'] }}"
                                    class="btn btn-outline-primary w-100">View
                                    Details</a>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col">
                                <button type="button"
                                    onclick="deleteCourse('{{ route('api.courses.delete', $course['id']) }}')"
                                    class="btn btn-outline-danger w-100">Delete</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-warning text-center">No courses found. Add a new course to get
                    started!
                </div>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-center mt-4">
        {{ $courses->links('pagination::bootstrap-5') }}
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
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

        function deleteCourse(url) {
            Swal.fire({
                title: 'Confirm Delete',
                text: 'Are you sure you want to delete this course? This will delete all associated episodes.',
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
                                text: 'Course deleted successfully.'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'An error occurred while deleting the course.'
                            });
                        }
                    });
                }
            });
        }
    </script>
@endpush