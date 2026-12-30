@extends('admin.layouts.admin')

@section('title', 'Create Task')

@section('content')
    <div class="page-header">
        <div>
            <h2>Create Task</h2>
            <p>Create a task and assign it to any user account.</p>
        </div>
        <a href="{{ route('admin.tasks.index') }}" class="btn btn-secondary">Back to Tasks</a>
    </div>

    <section class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.tasks.store') }}">
                @csrf
                @include('admin.tasks._form')

                <div class="form-actions">
                    <button type="submit" class="btn">Create Task</button>
                    <a href="{{ route('admin.tasks.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
