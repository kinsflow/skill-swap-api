<x-mail::message>
# Verify Your Email Address

Hi {{ $user->display_name ?? $user->username }},

Thanks for registering with SkillSwap! Please click the button below to verify your email address.

<x-mail::button :url="$verificationUrl">
Verify Email Address
</x-mail::button>

This link will expire in {{ $expiresIn }}.

**Can't click the button?**

Copy and paste this link into your browser:
{{ $verificationUrl }}

**Or enter this code manually:**
`{{ $token }}`

---

**Security Note:** If you didn't create a SkillSwap account, you can safely ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
