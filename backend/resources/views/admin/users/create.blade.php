@extends('admin.layouts.admin')

@section('title', 'Create User')

@section('content')
    <div class="page-header">
        <div>
            <h2>Create User</h2>
            <p>Provision a new standard user or administrator account.</p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Back to Users</a>
    </div>

    <section class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                @include('admin.users._form')

                <div class="form-actions">
                    <button type="submit" class="btn">Create User</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
