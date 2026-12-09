@extends('layouts.master')

@section('title', 'Permission Details')

@section('content')
@component('common-components.breadcrumb')
    @slot('pagetitle') Masters @endslot
    @slot('title') Permission Details @endslot
@endcomponent

<div class="card">
    <div class="card-header bg-transparent border-bottom">
        <h4 class="card-title mb-0">Permission: {{ $permission->name }}</h4>
    </div>
    <div class="card-body">
        <div class="mb-4">
            <h5>Roles With This Permission</h5>
            <div class="d-flex flex-wrap gap-2 mt-2">
                @forelse($permission->roles as $role)
                    <span class="badge bg-info font-size-13">{{ $role->name }}</span>
                @empty
                    <span class="badge bg-secondary font-size-13">No Roles Assigned</span>
                @endforelse
            </div>
        </div>

        <div>
            <a href="{{ route('permissions.index') }}" class="btn btn-secondary">
                <i class="uil uil-arrow-left"></i> Back to Permissions
            </a>
            @can('permission-edit')
                <a href="{{ route('permissions.edit', Crypt::encrypt($permission->id)) }}" class="btn btn-warning">
                    <i class="uil uil-edit"></i> Edit Permission
                </a>
            @endcan
        </div>
    </div>
</div>
@endsection
