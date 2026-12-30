@extends('admin.layouts.admin')

@section('title', 'Edit Task')

@section('content')
    <div class="page-header">
        <div>
            <h2>Edit Task #{{ $task->id }}</h2>
            <p>Update task details, status, due date, or reassign ownership.</p>
        </div>
        <a href="{{ route('admin.tasks.index') }}" class="btn btn-secondary">Back to Tasks</a>
    </div>

    <section class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.tasks.update', $task) }}">
                @csrf
                @method('PUT')
                @include('admin.tasks._form', ['task' => $task])

                <div class="form-actions">
                    <button type="submit" class="btn">Save Changes</button>
                    <a href="{{ route('admin.tasks.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
