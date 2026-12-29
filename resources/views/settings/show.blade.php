@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <h1>Settings</h1>
    @foreach ($unhandled as $name)
        <p class="message error">No open counter handles {{ $name }}, so people who choose it will not be called.</p>
    @endforeach

    <section class="group">
        <h2>Business</h2>
        <form method="POST" action="{{ route('settings.business') }}" class="line-form">
            @csrf @method('PUT')
            <label class="field grow">Name<input name="business_name" value="{{ $business->business_name }}" maxlength="60" required></label>
            <label class="field">Highlight colour<input type="color" name="accent" value="{{ $business->accent }}"></label>
            <label class="check"><input type="checkbox" name="accepting" value="1" @checked($business->accepting)> Taking new tickets online</label>
            <button class="solid">Save</button>
        </form>
    </section>

    <section class="group">
        <h2>Services</h2>
        <p class="muted">The letters start each ticket number, such as C-001. Lower order numbers are listed first.</p>
        @foreach ($services as $service)
            <div class="item">
                <form method="POST" action="{{ route('settings.services.update', $service) }}" class="line-form">
                    @csrf @method('PUT')
                    <label class="field grow">Name<input name="name" value="{{ $service->name }}" maxlength="60" required></label>
                    <label class="field short">Letters<input name="prefix" value="{{ $service->prefix }}" maxlength="3" pattern="[A-Za-z]{1,3}" required></label>
                    <label class="field short">Order<input name="sort" type="number" min="0" max="999" value="{{ $service->sort }}"></label>
                    <label class="check"><input type="checkbox" name="active" value="1" @checked($service->active)> On</label>
                    <button aria-label="Save {{ $service->name }}">Save</button>
                </form>
                @if (! $service->tickets_count)
                    <form method="POST" action="{{ route('settings.services.delete', $service) }}" data-confirm="Delete {{ $service->name }}?">
                        @csrf @method('DELETE')<button class="plain" aria-label="Delete {{ $service->name }}">Delete</button>
                    </form>
                @endif
            </div>
        @endforeach
        <form method="POST" action="{{ route('settings.services.store') }}" class="line-form new">
            @csrf
            <label class="field grow">New service<input name="name" maxlength="60" required></label>
            <label class="field short">Letters<input name="prefix" maxlength="3" pattern="[A-Za-z]{1,3}" required></label>
            <button class="solid">Add service</button>
        </form>
    </section>

    <section class="group">
        <h2>Counters</h2>
        <p class="muted">A counter can be a desk, a chair, a room or a window. Tick what each one handles.</p>
        @foreach ($counters as $counter)
            <div class="item">
                <form method="POST" action="{{ route('settings.counters.update', $counter) }}" class="line-form">
                    @csrf @method('PUT')
                    <label class="field grow">Name<input name="name" value="{{ $counter->name }}" maxlength="30" required></label>
                    <label class="check"><input type="checkbox" name="active" value="1" @checked($counter->active)> On</label>
                    <button aria-label="Save {{ $counter->name }}">Save</button>
                    <fieldset class="ticks">
                        <legend class="sr-only">Services at {{ $counter->name }}</legend>
                        @foreach ($services as $service)
                            <label class="check"><input type="checkbox" name="services[]" value="{{ $service->id }}" @checked($counter->services->contains($service))> {{ $service->name }}</label>
                        @endforeach
                    </fieldset>
                </form>
                @if (! $counter->tickets_count)
                    <form method="POST" action="{{ route('settings.counters.delete', $counter) }}" data-confirm="Delete {{ $counter->name }}?">
                        @csrf @method('DELETE')<button class="plain" aria-label="Delete {{ $counter->name }}">Delete</button>
                    </form>
                @endif
            </div>
        @endforeach
        <form method="POST" action="{{ route('settings.counters.store') }}" class="line-form new">
            @csrf
            <label class="field grow">New counter<input name="name" maxlength="30" required></label>
            @foreach ($services as $service)<input type="hidden" name="services[]" value="{{ $service->id }}">@endforeach
            <button class="solid">Add counter</button>
        </form>
    </section>

    <section class="group">
        <h2>Staff</h2>
        <p class="muted">Admins can change these settings. Everyone else can only call people.</p>
        @foreach ($staff as $member)
            <div class="item">
                <form method="POST" action="{{ route('settings.staff.update', $member) }}" class="line-form">
                    @csrf @method('PUT')
                    <label class="field grow">{{ $member->email }}<input name="name" value="{{ $member->name }}" maxlength="255" required></label>
                    <label class="check"><input type="checkbox" name="is_admin" value="1" @checked($member->is_admin)> Admin</label>
                    <label class="check"><input type="checkbox" name="active" value="1" @checked($member->active)> Can log in</label>
                    <button aria-label="Save {{ $member->name }}">Save</button>
                </form>
            </div>
        @endforeach
        <form method="POST" action="{{ route('settings.staff.store') }}" class="line-form new">
            @csrf
            <label class="field grow">New staff member<input name="name" maxlength="255" autocomplete="off" required></label>
            <label class="field grow">Email<input name="email" type="email" maxlength="255" autocomplete="off" required></label>
            <label class="field grow">First password<input name="password" type="password" minlength="8" autocomplete="new-password" required></label>
            <label class="check"><input type="checkbox" name="is_admin" value="1"> Admin</label>
            <button class="solid">Add staff</button>
        </form>
    </section>
@endsection
