@extends('admin.layouts.admin')

@section('title', 'Edit User')

@section('content')
    <div class="page-header">
        <div>
            <h2>Edit User: {{ $managedUser->name }}</h2>
            <p>Update profile details, role assignment, status, or reset password.</p>
        </div>
        <a href="{{ route('admin.users.show', $managedUser) }}" class="btn btn-secondary">Back to Profile</a>
    </div>

    <section class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.update', $managedUser) }}">
                @csrf
                @method('PUT')
                @include('admin.users._form', ['managedUser' => $managedUser])

                <div class="form-actions">
                    <button type="submit" class="btn">Save Changes</button>
                    <a href="{{ route('admin.users.show', $managedUser) }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
