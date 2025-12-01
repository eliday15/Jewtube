@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Categories</h2>
        <a href="/categories/new" class="btn btn-primary-modern"><i class="bi bi-plus me-2"></i>Add New Category</a>
    </div>

    <!-- Search Bar -->
    <form method="GET" action="/categories" class="mb-4">
        <div class="input-group">
            <input type="text" name="search" class="form-control"
                placeholder="Search categories by title" value="{{ request('search') }}">
            <button type="submit" class="btn btn-outline-primary">Search</button>
        </div>
    </form>

    <!-- Categories List -->
    <div class="row">
        @forelse($categories as $category)
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="modern-card h-100">
                    <div class="card-body-modern d-flex flex-column">
                        <h5 class="fw-bold text-primary mb-3">{{ $category['name'] }}</h5>
                        <p class="text-muted">Courses:
                            <strong>{{ count($courses->where('category_id', $category['id'])) }}</strong>
                        </p>
                        <p class="text-muted">Enabled:
                            <strong>{{ $category['enabled'] ? 'Yes' : 'No' }}</strong></p>

                        <div class="row mt-auto">
                            <div class="col">
                                <a href="/categories/{{ $category['id'] }}"
                                    class="btn btn-outline-primary w-100">View
                                    Details</a>
                            </div>
                            <div class="col">
                                <button onclick="deleteCategory('{{ route('api.categories.delete', $category['id']) }}')" type="button"
                                    class="btn btn-outline-danger w-100">Delete</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-warning text-center">No categories found. Add a new category to get
                    started!
                </div>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-center mt-4">
        {{ $categories->links('pagination::bootstrap-5') }}
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function deleteCategory(url) {
            Swal.fire({
                title: 'Confirm Delete',
                text: 'Are you sure you want to delete this category? This will delete all associated courses.',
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
                        if(response.ok) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success',
                                text: 'Category deleted successfully.'
                            }).then(() => {
                                window.location.reload();
                            });
                        }
                        else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'An error occurred while deleting the category.'
                            });
                        }
                    });
                } 
            });
        }
    </script>
@endpush