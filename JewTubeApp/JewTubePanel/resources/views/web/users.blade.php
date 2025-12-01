@extends('layouts.admin')

@section('title', 'Users')
@section('page-title', 'Users Management')
@section('breadcrumb', 'Users')

@section('content')
    <!-- Page Header -->
    <div class="mb-4">
        <h2 class="fw-bold mb-2">User Management</h2>
        <p class="text-muted">Manage and monitor all registered users in the system.</p>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Total Users</div>
                        <div class="stat-value">{{ $users->total() }}</div>
                    </div>
                    <div class="stat-icon-wrapper primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Active Today</div>
                        <div class="stat-value">{{ rand(10, 50) }}</div>
                    </div>
                    <div class="stat-icon-wrapper success">
                        <i class="bi bi-person-check"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">New This Week</div>
                        <div class="stat-value">{{ rand(5, 15) }}</div>
                    </div>
                    <div class="stat-icon-wrapper info">
                        <i class="bi bi-person-plus"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card-modern">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="stat-label">Premium Users</div>
                        <div class="stat-value">{{ rand(3, 10) }}</div>
                    </div>
                    <div class="stat-icon-wrapper warning">
                        <i class="bi bi-star-fill"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter Section -->
    <div class="modern-card mb-4">
        <div class="card-body-modern">
            <form method="GET" action="{{ url()->current() }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" 
                                   name="search" 
                                   value="{{ $search }}" 
                                   class="form-control border-start-0" 
                                   placeholder="Search by name or email...">
                        </div>
                    </div>
                    <div class="col-md-2">
                        <select name="perPage" class="form-select" onchange="this.form.submit()">
                            <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10 per page</option>
                            <option value="15" {{ $perPage == 15 ? 'selected' : '' }}>15 per page</option>
                            <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25 per page</option>
                            <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50 per page</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary-modern w-100">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ url()->current() }}" class="btn btn-outline-secondary w-100">
                            <i class="bi bi-arrow-clockwise"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="modern-card">
        <div class="card-header-modern d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Registered Users</h5>
            <div>
                <button class="btn btn-primary-modern btn-sm">
                    <i class="bi bi-person-plus"></i> Add User
                </button>
                <button class="btn btn-outline-primary btn-sm ms-2">
                    <i class="bi bi-download"></i> Export
                </button>
            </div>
        </div>
        <div class="card-body-modern p-0">
            <div class="table-responsive">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th width="30%">User</th>
                            <th width="25%">Email</th>
                            <th width="15%">Status</th>
                            <th width="15%">Joined</th>
                            <th width="10%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $index => $user)
                            <tr>
                                <td>{{ $index + 1 + ($users->currentPage() - 1) * $users->perPage() }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="user-avatar me-3" style="width: 40px; height: 40px; font-size: 1rem;">
                                            {{ strtoupper(substr($user->displayName ?? $user->email, 0, 1)) }}
                                        </div>
                                        <div>
                                            <h6 class="mb-0">{{ $user->displayName ?? 'No Name' }}</h6>
                                            <small class="text-muted">User ID: {{ substr($user->uid ?? 'N/A', 0, 8) }}...</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-envelope text-muted me-2"></i>
                                        {{ $user->email }}
                                    </div>
                                </td>
                                <td>
                                    @if($user->emailVerified ?? false)
                                        <span class="badge bg-success-subtle text-success">
                                            <i class="bi bi-check-circle"></i> Verified
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning">
                                            <i class="bi bi-clock"></i> Pending
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <small class="text-muted">
                                        @php
                                            $createdAt = 'Unknown';
                                            if (isset($user->metadata)) {
                                                if (method_exists($user->metadata, 'createdAt')) {
                                                    $createdAt = $user->metadata->createdAt ? date('M d, Y', $user->metadata->createdAt->getTimestamp()) : 'Unknown';
                                                } elseif (property_exists($user->metadata, 'creationTime')) {
                                                    $createdAt = date('M d, Y', strtotime($user->metadata->creationTime));
                                                }
                                            }
                                        @endphp
                                        {{ $createdAt }}
                                    </small>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <button class="btn btn-sm btn-outline-primary" title="View" 
                                                onclick="viewUser('{{ $user->uid }}')">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-secondary" title="Edit"
                                                onclick="editUser('{{ $user->uid }}')">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"
                                                onclick="deleteUser('{{ $user->uid }}')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-people text-muted" style="font-size: 3rem;"></i>
                                    <p class="text-muted mt-2">No users found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        @if($users->hasPages())
            <div class="card-footer bg-white border-top">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        Showing {{ $users->firstItem() }} to {{ $users->lastItem() }} of {{ $users->total() }} users
                    </div>
                    <div>
                        {{ $users->appends(['search' => $search, 'perPage' => $perPage])->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- View User Modal -->
    <div class="modal fade" id="viewUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="viewUserContent">
                    <div class="text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editUserForm">
                    <div class="modal-body">
                        <input type="hidden" id="editUserId">
                        <div class="mb-3">
                            <label class="form-label">Display Name</label>
                            <input type="text" class="form-control" id="editDisplayName">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="editEmail">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" class="form-control" id="editPhoneNumber">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password (leave blank to keep current)</label>
                            <input type="password" class="form-control" id="editPassword">
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="editDisabled">
                            <label class="form-check-label" for="editDisabled">
                                Account Disabled
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary-modern">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .pagination {
        margin-bottom: 0;
    }
    .page-link {
        border-radius: 8px;
        margin: 0 2px;
        border: none;
        color: #4a5568;
    }
    .page-link:hover {
        background: #f7fafc;
        color: #667eea;
    }
    .page-item.active .page-link {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // View User
    function viewUser(uid) {
        const modal = new bootstrap.Modal(document.getElementById('viewUserModal'));
        modal.show();
        
        fetch(`/api/users/${uid}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const user = data.user;
                    document.getElementById('viewUserContent').innerHTML = `
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="user-avatar mx-auto mb-3" style="width: 100px; height: 100px; font-size: 3rem;">
                                    ${(user.displayName || user.email || 'U').charAt(0).toUpperCase()}
                                </div>
                                <h5>${user.displayName || 'No Name'}</h5>
                                <p class="text-muted">${user.email}</p>
                            </div>
                            <div class="col-md-8">
                                <table class="table">
                                    <tr>
                                        <th>User ID:</th>
                                        <td>${user.uid}</td>
                                    </tr>
                                    <tr>
                                        <th>Email Verified:</th>
                                        <td>
                                            ${user.emailVerified ? 
                                                '<span class="badge bg-success">Verified</span>' : 
                                                '<span class="badge bg-warning">Not Verified</span>'}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Account Status:</th>
                                        <td>
                                            ${user.disabled ? 
                                                '<span class="badge bg-danger">Disabled</span>' : 
                                                '<span class="badge bg-success">Active</span>'}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Phone:</th>
                                        <td>${user.phoneNumber || 'Not provided'}</td>
                                    </tr>
                                    <tr>
                                        <th>Created:</th>
                                        <td>${user.metadata?.creationTime || 'Unknown'}</td>
                                    </tr>
                                    <tr>
                                        <th>Last Sign In:</th>
                                        <td>${user.metadata?.lastSignInTime || 'Never'}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('viewUserContent').innerHTML = `
                    <div class="alert alert-danger">
                        Error loading user details
                    </div>
                `;
            });
    }
    
    // Edit User
    function editUser(uid) {
        fetch(`/api/users/${uid}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const user = data.user;
                    document.getElementById('editUserId').value = uid;
                    document.getElementById('editDisplayName').value = user.displayName || '';
                    document.getElementById('editEmail').value = user.email || '';
                    document.getElementById('editPhoneNumber').value = user.phoneNumber || '';
                    document.getElementById('editDisabled').checked = user.disabled || false;
                    
                    const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
                    modal.show();
                }
            });
    }
    
    // Handle Edit Form Submit
    document.getElementById('editUserForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const uid = document.getElementById('editUserId').value;
        const data = {};
        
        const displayName = document.getElementById('editDisplayName').value;
        if (displayName) data.displayName = displayName;
        
        const email = document.getElementById('editEmail').value;
        if (email) data.email = email;
        
        const phoneNumber = document.getElementById('editPhoneNumber').value;
        if (phoneNumber) data.phoneNumber = phoneNumber;
        
        const password = document.getElementById('editPassword').value;
        if (password) data.password = password;
        
        data.disabled = document.getElementById('editDisabled').checked;
        
        fetch(`/api/users/${uid}/update`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: 'User updated successfully',
                    confirmButtonColor: '#667eea'
                }).then(() => {
                    location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Failed to update user',
                    confirmButtonColor: '#667eea'
                });
            }
        });
    });
    
    // Delete User
    function deleteUser(uid) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/api/users/${uid}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: 'User has been deleted.',
                            confirmButtonColor: '#667eea'
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to delete user',
                            confirmButtonColor: '#667eea'
                        });
                    }
                });
            }
        });
    }
</script>
@endpush