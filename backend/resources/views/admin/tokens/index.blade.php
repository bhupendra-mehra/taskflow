@extends('admin.layouts.admin')

@section('title', 'API Tokens')

@section('content')
    <div class="page-header">
        <div>
            <h2>Active API Tokens</h2>
            <p>Review and revoke active Laravel Sanctum personal access tokens. Secret hashes are never displayed.</p>
        </div>
    </div>

    <section class="card">
        @if ($tokens->isEmpty())
            <div class="empty-state">No active Sanctum API tokens exist.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Token Name</th>
                            <th>Owner</th>
                            <th>Created</th>
                            <th>Last Used</th>
                            <th>Expires</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tokens as $token)
                            <tr>
                                <td class="cell-primary">{{ $token->name }}</td>
                                <td>
                                    @if ($token->tokenable)
                                        <a href="{{ route('admin.users.show', $token->tokenable) }}">
                                            {{ $token->tokenable->name }}
                                        </a>
                                        <div class="cell-sub">{{ $token->tokenable->email }}</div>
                                    @else
                                        <span class="text-muted">Deleted user</span>
                                    @endif
                                </td>
                                <td class="cell-sub">{{ $token->created_at?->diffForHumans() }}</td>
                                <td class="cell-sub">{{ $token->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                                <td class="cell-sub">{{ $token->expires_at?->toDateString() ?? 'Never' }}</td>
                                <td>
                                    <form method="POST"
                                          action="{{ route('admin.tokens.destroy', $token) }}"
                                          class="inline-form"
                                          data-confirm="Revoke token &quot;{{ $token->name }}&quot;? Any client using it will be signed out immediately.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $tokens->links('admin.partials.pagination') }}
        @endif
    </section>
@endsection
