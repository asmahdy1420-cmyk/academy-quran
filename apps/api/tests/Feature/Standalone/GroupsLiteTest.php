<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\GroupLessons;

uses(GroupLessons::class);

beforeEach(fn () => $this->setUpGroups());

it('seats students in a halaqa\'s lessons to come, up to its seats', function () {
    $group = $this->group(capacity: 2);
    expect(DB::table('sessions')->where('group_id', $group->id)->count())->toBe(16);

    $joined = $this->join($group, $first = $this->student());
    expect($joined->lessons)->toBe(16)->and($joined->seat)->toBe(1);
    $this->join($group, $this->student());

    expect(fn () => $this->join($group, $this->student()))->toThrow(ValidationException::class);
    expect(fn () => $this->join($group, $first))->toThrow(ValidationException::class);
    expect(DB::table('session_participants')->where('role', 'student')->count())->toBe(32);
});
