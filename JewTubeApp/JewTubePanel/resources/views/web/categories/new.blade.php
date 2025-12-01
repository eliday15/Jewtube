@extends('layouts.admin')

@section('title', 'Add New Category')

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

    <h2 class="fw-bold mb-4">Add New Category</h2>

    <!-- Form to Add Category -->
    <form action="{{ route('api.categories.new') }}" method="POST" class="modern-card">
        @csrf <!-- Token de seguridad de Laravel -->
        <div class="card-body-modern">
            <div class="mb-3">
                <label for="name" class="form-label">Category Name</label>
                <input type="text" name="name" id="name" class="form-control"
                    placeholder="Enter category name" required maxlength="255">
            </div>

            <div class="mb-3">
                <label for="check-5" class="form-label">Enabled</label>
                <div class="checkbox-wrapper-5">
                    <div class="check">
                        <!-- Campo oculto para enviar 0 si el checkbox no está marcado -->
                        <input type="hidden" name="enabled" id="enabled-hidden" value="0">
                        <!-- Checkbox para enviar 1 si está marcado -->
                        <input id="check-5" name="enabled" type="checkbox" value="1">
                        <label for="check-5"></label>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-between">
                <a href="/categories" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary-modern">Add Category</button>
            </div>
        </div>
    </form>
@endsection

@push('styles')
    <style>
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
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkbox = document.getElementById('check-5');
            const hiddenField = document.getElementById('enabled-hidden');

            // Cambiar el valor del campo oculto basado en el estado del checkbox
            checkbox.addEventListener('change', function() {
                if (checkbox.checked) {
                    hiddenField.value = 1; // Si está marcado, el valor es 1
                } else {
                    hiddenField.value = 0; // Si no está marcado, el valor es 0
                }
            });
        });
    </script>
@endpush