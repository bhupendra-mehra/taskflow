<div class="form-group">
    <label for="title">Title *</label>
    <input id="title" type="text" name="title" value="{{ old('title', $task->title ?? '') }}" required maxlength="255" placeholder="Task title">
    @error('title')
        <div class="field-error">{{ $message }}</div>
    @enderror
</div>

<div class="form-group">
    <label for="description">Description</label>
    <textarea id="description" name="description" placeholder="Optional task details...">{{ old('description', $task->description ?? '') }}</textarea>
    @error('description')
        <div class="field-error">{{ $message }}</div>
    @enderror
</div>

<div class="form-grid">
    <div class="form-group">
        <label for="user_id">Assigned user *</label>
        <select id="user_id" name="user_id" required>
            <option value="">Select a user...</option>
            @foreach ($users as $owner)
                <option value="{{ $owner->id }}"
                    @selected((string) old('user_id', $task->user_id ?? $selectedUserId ?? '') === (string) $owner->id)>
                    {{ $owner->name }} ({{ $owner->email }})
                </option>
            @endforeach
        </select>
        @error('user_id')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="status">Status *</label>
        <select id="status" name="status" required>
            @foreach (['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $task->status ?? 'pending') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="form-group">
    <label for="due_date">Due date</label>
    <input id="due_date" type="date" name="due_date" value="{{ old('due_date', isset($task) && $task->due_date ? $task->due_date->toDateString() : '') }}">
    @error('due_date')
        <div class="field-error">{{ $message }}</div>
    @enderror
</div>
