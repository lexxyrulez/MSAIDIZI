<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Helper;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelperTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2026-12-27 10:00:00');
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function form(array $changes = []): array
    {
        return $changes + [
            'birth_year' => 1998,
            'region' => 'Dar es Salaam',
            'area' => 'Kinondoni, Mwananyamala',
            'skills' => ['cooking', 'children'],
            'experience' => 3,
            'education' => 'primary',
            'stay' => 'live_in',
            'salary' => 150000,
            'about' => 'Ninapenda watoto na ninapika vizuri.',
            'letter' => UploadedFile::fake()->create('barua.pdf', 200, 'application/pdf'),
            'photos' => [
                'face' => UploadedFile::fake()->image('uso.jpg', 2000, 1500),
                'body' => UploadedFile::fake()->image('mwili.jpg', 600, 900),
                'other' => UploadedFile::fake()->image('nyingine.jpg', 600, 900),
            ],
        ] + self::FAMILY;
    }

    private const FAMILY = [
        'leader_name' => 'Ally Mussa', 'leader_title' => 'street_chair', 'leader_phone' => '0651 111 111',
        'parent_name' => 'Mwanaidi Juma', 'parent_relation' => 'mother', 'parent_phone' => '0652222222',
    ];

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function helper(array $attributes = []): Helper
    {
        $user = User::factory()->helper()->create(['name' => 'Neema Juma']);
        $helper = new Helper([
            'birth_year' => 1998, 'region' => 'Dar es Salaam', 'area' => 'Kinondoni', 'skills' => ['cooking'],
            'experience' => 2, 'stay' => 'live_in', 'leader_name' => 'Ally Mussa', 'leader_title' => 'street_chair',
            'leader_phone' => '0651111111', 'parent_name' => 'Mwanaidi Juma', 'parent_relation' => 'mother', 'parent_phone' => '0652222222',
        ]);
        $helper->forceFill($attributes + [
            'photos' => ['face' => 'photos/uso.jpg', 'body' => 'photos/mwili.jpg', 'other' => 'photos/nyingine.jpg'],
            'letter' => 'letters/barua.pdf', 'letter_status' => 'approved', 'checked_at' => now(),
        ]);
        $user->helper()->save($helper);
        Storage::disk('local')->put('letters/barua.pdf', '%PDF-1.4 barua');

        return $helper->fresh();
    }

    public function test_a_helper_sends_her_profile_and_waits_for_the_check(): void
    {
        $user = User::factory()->helper()->create();

        $this->actingAs($user)->put(route('profile.update'), $this->form())->assertRedirect(route('dashboard'));

        $helper = $user->fresh()->helper;
        $this->assertSame('pending', $helper->letter_status);
        $this->assertSame('0651111111', $helper->leader_phone);
        Storage::disk('local')->assertExists([$helper->letter, ...array_values($helper->photos)]);
        $this->assertSame(800, getimagesize(Storage::disk('local')->path($helper->photos['face']))[0]);
        $this->get(route('home'))->assertDontSee($user->name);
        $this->get(route('helpers.show', $helper))->assertOk()->assertSee('Wenye nyumba bado hawauoni wasifu wako');
        auth()->logout();
        $this->get(route('helpers.show', $helper))->assertNotFound();
    }

    public function test_the_letter_is_required_and_helpers_must_be_adults(): void
    {
        $user = User::factory()->helper()->create();

        $this->actingAs($user)->put(route('profile.update'), $this->form(['letter' => null]))->assertSessionHasErrors('letter');
        $this->actingAs($user)->put(route('profile.update'), $this->form(['birth_year' => 2010]))->assertSessionHasErrors('birth_year');
        $this->assertNull($user->fresh()->helper);
    }

    public function test_three_photos_a_leader_and_a_parent_are_required(): void
    {
        $user = User::factory()->helper()->create();
        $form = $this->form();
        unset($form['photos']['other']);

        $this->actingAs($user)->put(route('profile.update'), $form)->assertSessionHasErrors('photos.other');
        $this->actingAs($user)->put(route('profile.update'), $this->form(['parent_phone' => '']))->assertSessionHasErrors('parent_phone');
        $this->actingAs($user)->put(route('profile.update'), $this->form(['parent_phone' => $user->phone]))->assertSessionHasErrors('parent_phone');
        $this->actingAs($user)->put(route('profile.update'), $this->form(['parent_phone' => '0651111111']))->assertSessionHasErrors('parent_phone');
        $this->actingAs($user)->put(route('profile.update'), $this->form(['leader_title' => 'king']))->assertSessionHasErrors('leader_title');
        $this->assertNull($user->fresh()->helper);
    }

    public function test_households_see_all_three_photos_only_after_approval(): void
    {
        $helper = $this->helper(['letter_status' => 'pending']);
        foreach ($helper->photos as $path) {
            Storage::disk('local')->put($path, 'jpg');
        }

        $this->get(route('helpers.photo', [$helper, 'body']))->assertNotFound();
        $helper->forceFill(['letter_status' => 'approved'])->save();
        foreach (['face', 'body', 'other'] as $slot) {
            $this->get(route('helpers.photo', [$helper, $slot]))->assertOk();
        }
        $this->get('/picha/'.$helper->id.'/letter')->assertNotFound();
    }

    public function test_phone_numbers_and_links_are_refused_in_the_description(): void
    {
        $user = User::factory()->helper()->create();

        foreach (['Nipigie 0712 345 678', 'Niangalie www.mfano.com'] as $about) {
            $this->actingAs($user)->put(route('profile.update'), $this->form(['about' => $about]))->assertSessionHasErrors('about');
        }
    }

    public function test_households_never_see_the_profile_page_of_another_role(): void
    {
        $this->actingAs(User::factory()->create())->get(route('profile.edit'))->assertNotFound();
    }

    public function test_the_admin_approves_and_the_helper_appears_or_refuses_with_a_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $helper = $this->helper(['letter_status' => 'pending', 'checked_at' => null]);

        $this->actingAs($admin)->get(route('admin.helpers.index'))->assertOk()->assertSee(['Neema Juma', 'Ally Mussa', '0652222222']);
        $this->actingAs($admin)->patch(route('admin.helpers.approve', $helper), ['letter_ok' => 1, 'leader_called' => 1])->assertSessionHasErrors('parent_called');
        $this->assertSame('pending', $helper->fresh()->letter_status);

        $this->actingAs($admin)->patch(route('admin.helpers.approve', $helper), ['letter_ok' => 1, 'leader_called' => 1, 'parent_called' => 1, 'check_note' => 'Mama amethibitisha']);
        $helper->refresh();
        $this->assertSame($admin->id, $helper->checked_by);
        $this->assertNotNull($helper->parent_called_at);
        auth()->logout();
        $this->get(route('home'))->assertSee('Neema');
        $this->get(route('helpers.show', $helper))->assertDontSee(['Mama amethibitisha', '0652222222']);

        $this->actingAs($admin)->patch(route('admin.helpers.reject', $helper), ['letter_note' => 'Haina muhuri']);
        $this->assertSame('rejected', $helper->fresh()->letter_status);
        $this->actingAs($helper->user)->get(route('dashboard'))->assertSee('Haina muhuri');
    }

    public function test_only_the_helper_and_the_admin_can_open_the_letter(): void
    {
        $helper = $this->helper();

        $this->get(route('helpers.letter', $helper))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('helpers.letter', $helper))->assertNotFound();
        $this->actingAs($helper->user)->get(route('helpers.letter', $helper))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('helpers.letter', $helper))->assertOk();
    }

    public function test_only_households_can_open_a_number_and_each_opening_is_recorded(): void
    {
        $helper = $this->helper();
        $household = User::factory()->create();

        $this->get(route('helpers.show', $helper))->assertOk()->assertDontSee($helper->user->phone);
        $this->actingAs(User::factory()->helper()->create())->post(route('helpers.contact', $helper))->assertSessionHasErrors('contact');

        $this->actingAs($household)->post(route('helpers.contact', $helper));
        $this->actingAs($household)->post(route('helpers.contact', $helper));
        $this->assertSame(1, Contact::count());
        $this->actingAs($household)->get(route('helpers.show', $helper))->assertSee($helper->user->phone);
        $this->actingAs($household)->get(route('dashboard'))->assertSee($helper->user->phone);
        $this->actingAs($helper->user)->get(route('dashboard'))->assertSee($household->phone);
    }

    public function test_a_household_can_open_only_a_few_new_numbers_a_day(): void
    {
        $household = User::factory()->create();
        foreach (range(1, Contact::DAILY_LIMIT) as $i) {
            Contact::create(['helper_id' => $this->helper()->id, 'user_id' => $household->id]);
        }

        $this->actingAs($household)->post(route('helpers.contact', $this->helper()))->assertSessionHasErrors('contact');
        $this->travel(25)->hours();
        $this->actingAs($household)->post(route('helpers.contact', $this->helper()))->assertSessionHasNoErrors();
    }

    public function test_searching_by_region_work_and_living(): void
    {
        $this->helper(['region' => 'Arusha', 'skills' => ['children'], 'stay' => 'day']);
        $this->helper(['region' => 'Dar es Salaam', 'skills' => ['cooking'], 'stay' => 'live_in']);

        $this->assertSame(1, $this->get(route('home', ['region' => 'Arusha']))->viewData('helpers')->total());
        $this->assertSame(1, $this->get(route('home', ['skill' => 'children']))->viewData('helpers')->total());
        $this->assertSame(1, $this->get(route('home', ['stay' => 'live_in']))->viewData('helpers')->total());
        $this->assertSame(2, $this->get(route('home'))->viewData('helpers')->total());
    }

    public function test_hidden_and_blocked_helpers_disappear_from_the_list(): void
    {
        $helper = $this->helper();

        $this->actingAs($helper->user)->patch(route('profile.available'));
        $this->assertSame(0, $this->get(route('home'))->viewData('helpers')->total());
        $this->actingAs($helper->user)->patch(route('profile.available'));
        $helper->user->forceFill(['suspended_at' => now()])->save();
        auth()->logout();
        $this->assertSame(0, $this->get(route('home'))->viewData('helpers')->total());
    }

    public function test_moving_or_a_new_letter_sends_the_profile_back_for_checking(): void
    {
        $helper = $this->helper();
        $form = collect($this->form(['region' => 'Dar es Salaam', 'area' => 'Kinondoni']))->except(['letter', 'photos'])->all();

        $this->actingAs($helper->user)->put(route('profile.update'), ['about' => 'Mpya'] + $form);
        $this->assertSame('approved', $helper->fresh()->letter_status);

        $this->actingAs($helper->user)->put(route('profile.update'), ['area' => 'Ubungo'] + $form);
        $this->assertSame('pending', $helper->fresh()->letter_status);

        $helper->forceFill(['letter_status' => 'approved'])->save();
        $this->actingAs($helper->user)->put(route('profile.update'), ['area' => 'Ubungo', 'parent_phone' => '0653333333'] + $form);
        $this->assertSame('pending', $helper->fresh()->letter_status);

        $helper->forceFill(['letter_status' => 'approved'])->save();
        $this->actingAs($helper->user)->put(route('profile.update'), ['area' => 'Ubungo', 'parent_phone' => '0653333333', 'photos' => ['body' => UploadedFile::fake()->image('mpya.jpg')]] + $form);
        $this->assertSame('pending', $helper->fresh()->letter_status);
    }

    public function test_the_admin_is_warned_when_a_parent_number_is_shared(): void
    {
        $first = $this->helper(['letter_status' => 'pending']);
        $this->helper(['letter_status' => 'pending']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.helpers.index'))
            ->assertSee('Namba hii ya mzazi inatumika pia mara 1');
        $this->assertSame(['0652222222' => 1], $this->get(route('admin.helpers.index'))->viewData('shared'));
        $first->forceFill(['parent_phone' => '0659999999'])->save();
        $this->assertSame([], $this->get(route('admin.helpers.index'))->viewData('shared'));
    }

    public function test_only_the_super_admin_adds_admins_and_nobody_touches_the_super_admin(): void
    {
        $super = User::factory()->admin()->create(['is_super' => true]);
        $admin = User::factory()->admin()->create();
        $household = User::factory()->create();
        $helper = User::factory()->helper()->create();

        $this->actingAs($admin)->patch(route('admin.users.admin', $household))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.users.suspend', $super))->assertForbidden();
        $this->actingAs($admin)->patch(route('admin.users.password', $super))->assertForbidden();
        $this->actingAs($super)->patch(route('admin.users.admin', $helper))->assertForbidden();

        $this->actingAs($super)->patch(route('admin.users.admin', $household));
        $this->assertTrue($household->fresh()->is_admin);
        $this->actingAs($super)->patch(route('admin.users.admin', $household));
        $this->assertFalse($household->fresh()->is_admin);
    }

    public function test_reports_go_both_ways_but_only_between_people_who_met_here(): void
    {
        $helper = $this->helper();
        $household = User::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($helper->user)->post(route('users.report', $household), ['reason' => 'money'])->assertNotFound();
        $this->actingAs($household)->post(route('helpers.contact', $helper));
        $this->actingAs($helper->user)->post(route('users.report', $household), ['reason' => 'money', 'details' => 'Aliniomba nauli'])->assertSessionHas('status');
        $this->actingAs($household)->post(route('users.report', $helper->user), ['reason' => 'fake'])->assertSessionHas('status');
        $this->actingAs($household)->post(route('users.report', $stranger), ['reason' => 'fake'])->assertNotFound();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.reports.index'))->assertOk()->assertSee('Aliniomba nauli');
    }

    public function test_deleting_the_account_removes_her_files(): void
    {
        $helper = $this->helper();
        $helper->user->forceFill(['password' => 'siri123'])->save();

        $this->actingAs($helper->user)->delete('/account', ['delete_password' => 'siri123']);

        Storage::disk('local')->assertMissing('letters/barua.pdf');
        $this->assertModelMissing($helper);
    }
}
