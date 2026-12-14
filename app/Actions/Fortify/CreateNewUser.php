<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Domains\Analytics\EventName;
use App\Domains\Analytics\EventRecorder;
use App\Domains\Identity\PublisherType;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\Locales;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'locale' => ['nullable', Rule::in(Locales::codes())],
            'purpose' => ['nullable', Rule::in(['seek', 'publish'])],
            'publisher_type' => ['nullable', 'required_if:purpose,publish', Rule::in(PublisherType::enabled())],
        ])->validate();

        $publishing = ($input['purpose'] ?? null) === 'publish';
        $locale = $input['locale'] ?? app()->getLocale();

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'locale' => $locale,
            'publisher_type' => $publishing ? $input['publisher_type'] : null,
        ]);

        app()->setLocale($locale);
        Cookie::queue(SetLocale::COOKIE, $locale, 60 * 24 * 365);
        if ($publishing) {
            // Where to go once the email address is confirmed.
            session()->put('url.intended', route('publish'));
        }

        app(EventRecorder::class)->record(EventName::UserRegistered);

        return $user;
    }
}
