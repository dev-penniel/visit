<?php

use App\Enums\BusinessStatus;
use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\User;
use App\Notifications\BusinessStatusChanged;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
});

test('guests are redirected away from the admin area', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
});

test('customers cannot access the admin area', function () {
    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('business admins cannot access the platform admin area', function () {
    $business = Business::factory()->create();

    $this->actingAs($business->owner)
        ->get(route('admin.dashboard'))
        ->assertForbidden();

    $this->actingAs($business->owner)
        ->get(route('admin.businesses.index'))
        ->assertForbidden();
});

test('platform admins can open every admin section', function () {
    $admin = User::factory()->platformAdmin()->create();

    foreach ([
        'admin.dashboard',
        'admin.businesses.index',
        'admin.bookings.index',
        'admin.plans.index',
        'admin.subscription-payments.index',
        'admin.customers.index',
        'admin.registrations.index',
        'admin.settings.edit',
        'admin.activity.index',
    ] as $route) {
        $this->actingAs($admin)
            ->get(route($route))
            ->assertOk();
    }
});

test('only platform admins may approve a business', function () {
    $pending = Business::factory()->pending()->create();
    $admin = User::factory()->platformAdmin()->create();
    $customer = User::factory()->customer()->create();

    expect(Gate::forUser($admin)->allows('approve', $pending))->toBeTrue()
        ->and(Gate::forUser($customer)->allows('approve', $pending))->toBeFalse()
        ->and(Gate::forUser($pending->owner)->allows('approve', $pending))->toBeFalse();

    $pending->update(['status' => BusinessStatus::Approved]);

    expect(Gate::forUser($admin)->allows('approve', $pending->fresh()))->toBeFalse();
});

test('an approving admin stamps the review and notifies the owner', function () {
    Notification::fake();

    $pending = Business::factory()->pending()->create();
    $admin = User::factory()->platformAdmin()->create();

    Livewire::actingAs($admin)
        ->test('pages::admin.businesses')
        ->call('approve', $pending->id);

    $pending->refresh();

    expect($pending->status)->toBe(BusinessStatus::Approved)
        ->and($pending->approved_by)->toBe($admin->id)
        ->and($pending->approved_at)->not->toBeNull();

    Notification::assertSentTo($pending->owner, BusinessStatusChanged::class);

    expect(ActivityLog::query()->where('action', 'business.approved')->where('subject_id', $pending->id)->exists())->toBeTrue();
});

test('business admins cannot review their own workspace application', function () {
    $pending = Business::factory()->pending()->create();

    expect(Gate::forUser($pending->owner)->allows('approve', $pending))->toBeFalse()
        ->and(Gate::forUser($pending->owner)->allows('reject', $pending))->toBeFalse()
        ->and(Gate::forUser($pending->owner)->allows('suspend', $pending))->toBeFalse();
});
