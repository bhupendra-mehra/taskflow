@php
    $isEdit = isset($managedUser);
@endphp

<div class="form-grid">
    <div class="form-group">
        <label for="name">Full name *</label>
        <input id="name" type="text" name="name" value="{{ old('name', $managedUser->name ?? '') }}" required maxlength="255">
        @error('name')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="email">Email address *</label>
        <input id="email" type="email" name="email" value="{{ old('email', $managedUser->email ?? '') }}" required maxlength="255">
        @error('email')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="form-grid">
    <div class="form-group">
        <label for="role">Role *</label>
        <select id="role" name="role" required>
            <option value="user" @selected(old('role', $managedUser->role ?? 'user') === 'user')>User (API / SPA access)</option>
            <option value="admin" @selected(old('role', $managedUser->role ?? 'user') === 'admin')>Administrator (full portal access)</option>
        </select>
        @error('role')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="is_active">Account status</label>
        <label class="checkbox-row" style="margin-top: 10px;">
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $managedUser->is_active ?? true))>
            <span>Active (allow sign-in and API access)</span>
        </label>
        @error('is_active')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="form-grid">
    <div class="form-group">
        <label for="password">{{ $isEdit ? 'New password (optional)' : 'Password *' }}</label>
        <input id="password" type="password" name="password" {{ $isEdit ? '' : 'required' }} autocomplete="new-password">
        <div class="field-hint">Minimum 8 characters. {{ $isEdit ? 'Leave blank to keep the current password.' : '' }}</div>
        @error('password')
            <div class="field-error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password_confirmation">Confirm password {{ $isEdit ? '' : '*' }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" {{ $isEdit ? '' : 'required' }} autocomplete="new-password">
    </div>
</div>
