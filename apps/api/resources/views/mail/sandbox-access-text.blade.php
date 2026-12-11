{{-- The plain-text part of App\Mail\SandboxAccessMail: the same letter, nothing more. --}}
{!! $name ? __('sandbox.mail.hello', ['name' => $name]) : __('sandbox.mail.hello_anon') !!}

{!! __('sandbox.mail.intro') !!}

{!! __('sandbox.mail.academy') !!}: {!! $academy !!}

{!! __('sandbox.mail.open') !!}:
{!! $openUrl !!}

{!! __('sandbox.mail.until') !!}: {!! $until !!}

{!! __('sandbox.mail.roles_title') !!}
@foreach ($roles as $role)

{!! __('sandbox.roles.'.$role['role']) !!}
  {!! __('sandbox.mail.as') !!}: {!! $role['name'] !!}
  {!! __('sandbox.mail.email') !!}: {!! $role['email'] !!}
  {!! __('sandbox.mail.password') !!}: {!! $role['password'] !!}
  {!! __('sandbox.mail.enter.'.$role['role']) !!}: {!! $role['enter'] !!}
@endforeach

{!! __('sandbox.mail.note') !!}

{!! str_replace(':email', $contact, __('sandbox.mail.demo')) !!}
{!! $demoUrl !!}

--
{!! __('sandbox.mail.footer') !!} {!! $landing !!}
{!! __('sandbox.mail.why') !!}
