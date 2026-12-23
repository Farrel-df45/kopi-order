@extends('admin.layout')

@section('title', 'Member')

@section('content')
    <h1>Member</h1>

    @forelse ($members as $member)
        <article class="panel">
            <h2>{{ $member->name }}</h2>
            <p>{{ $member->phone }}, {{ $member->status_label }}</p>

            <form action="{{ route('admin.members.status', $member) }}" method="post">
                @csrf
                @method('PATCH')
                <label for="status-{{ $member->id }}">Ubah status</label>
                <div class="input-row">
                    <select id="status-{{ $member->id }}" name="status">
                        @foreach (\App\Models\Member::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($member->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn--primary">Simpan</button>
                </div>
            </form>
        </article>
    @empty
        <p class="state__empty">Belum ada pendaftar.</p>
    @endforelse
@endsection
