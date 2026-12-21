<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InputSanitizationTest extends TestCase
{
    use RefreshDatabase;

    /** @test Email harus mengandung karakter @ */
    public function email_must_contain_at_symbol(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'testuser',
            'name' => 'Test User',
            'email' => 'invalidemailwithoutat',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test Email dengan format tidak valid ditolak */
    public function invalid_email_format_is_rejected(): void
    {
        $invalidEmails = [
            'user@',
            '@domain.com',
            'user.domain.com',
            'user@domain',
            'user@@domain.com',
        ];

        foreach ($invalidEmails as $email) {
            $response = $this->post('/daftar', [
                'username' => 'testuser' . uniqid(),
                'name' => 'Test User',
                'email' => $email,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role' => 'peserta',
            ]);
            $response->assertSessionHasErrors('email', 'Email "' . $email . '" should be rejected');
        }

        $this->assertGuest();
    }

    /** @test Email dengan @ dan format valid diterima */
    public function valid_email_with_at_is_accepted(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'validuser',
            'name' => 'Valid User',
            'email' => 'valid@email.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasNoErrors('email');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'valid@email.com']);
    }

    /** @test Input berisi skrip JS (<script>) ditolak pada email */
    public function xss_script_tag_in_email_is_rejected(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'xssuser',
            'name' => '<script>alert("xss")</script>',
            'email' => 'xss@email.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'peserta',
        ]);

        // Nama dengan <script> harus ditolak (HTML tags not allowed in string validation by default)
        // Email itself doesn't contain XSS but name does - check if name field rejects it
        $response->assertSessionHasErrors(['name', 'email'] ?? ['name']);
        $this->assertGuest();
    }

    /** @test Input berisi skrip JS pada email ditolak */
    public function xss_script_tag_in_email_field_is_rejected(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'xssuser2',
            'name' => 'XSS User',
            'email' => '<script>alert("xss")</script>@email.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test Password terlalu pendek (kurang dari 8 karakter) ditolak */
    public function password_too_short_is_rejected(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'shortpw',
            'name' => 'Short PW',
            'email' => 'shortpw@email.com',
            'password' => 'Ab1!',
            'password_confirmation' => 'Ab1!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    /** @test Password minimal 8 karakter diterima */
    public function password_min_8_characters_is_accepted(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'min8pw',
            'name' => 'Min8 PW',
            'email' => 'min8@email.com',
            'password' => 'Ab123456!',
            'password_confirmation' => 'Ab123456!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasNoErrors('password');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'min8@email.com']);
    }

    /** @test Password tanpa huruf besar ditolak */
    public function password_without_uppercase_is_rejected(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'noupper',
            'name' => 'No Upper',
            'email' => 'noupper@email.com',
            'password' => 'password123!',
            'password_confirmation' => 'password123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    /** @test Password tanpa angka ditolak */
    public function password_without_number_is_rejected(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'nonum',
            'name' => 'No Num',
            'email' => 'nonum@email.com',
            'password' => 'Passwordabc!',
            'password_confirmation' => 'Passwordabc!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    /** @test Password tanpa simbol ditolak */
    public function password_without_symbol_is_rejected(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'nosymbol',
            'name' => 'No Symbol',
            'email' => 'nosymbol@email.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    /** @test Email terlalu panjang (lebih dari 255 karakter) ditolak */
    public function email_too_long_is_rejected(): void
    {
        $longEmail = str_repeat('a', 240) . '@' . str_repeat('b', 20) . '.com';

        $response = $this->post('/daftar', [
            'username' => 'longemail',
            'name' => 'Long Email',
            'email' => $longEmail,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test Username terlalu panjang ditolak */
    public function username_too_long_is_rejected(): void
    {
        $longUsername = str_repeat('a', 256);

        $response = $this->post('/daftar', [
            'username' => $longUsername,
            'name' => 'Long Username',
            'email' => 'longuser@email.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    /** @test Login dengan email yang tidak ada gagal dengan aman */
    public function login_with_nonexistent_email_fails_safely(): void
    {
        $response = $this->post('/masuk', [
            'email' => 'nonexistent@email.com',
            'password' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test Login dengan password salah gagal dengan aman */
    public function login_with_wrong_password_fails_safely(): void
    {
        User::factory()->create([
            'email' => 'existing@email.com',
            'password' => bcrypt('Password123!'),
            'role' => 'peserta',
        ]);

        $response = $this->post('/masuk', [
            'email' => 'existing@email.com',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test Registrasi dengan email duplikat ditolak */
    public function duplicate_email_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'duplicate@email.com',
            'password' => bcrypt('Password123!'),
            'role' => 'peserta',
        ]);

        $response = $this->post('/daftar', [
            'username' => 'dupuser',
            'name' => 'Dup User',
            'email' => 'duplicate@email.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    /** @test Registrasi dengan username duplikat ditolak */
    public function duplicate_username_is_rejected(): void
    {
        User::factory()->create([
            'username' => 'dupuser',
            'email' => 'original@email.com',
            'password' => bcrypt('Password123!'),
            'role' => 'peserta',
        ]);

        $response = $this->post('/daftar', [
            'username' => 'dupuser',
            'name' => 'Dup User',
            'email' => 'newuser@email.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    /** @test Konfirmasi password yang tidak cocok ditolak */
    public function password_confirmation_mismatch_is_rejected(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'mismatch',
            'name' => 'Mismatch User',
            'email' => 'mismatch@email.com',
            'password' => 'Password123!',
            'password_confirmation' => 'DifferentPassword123!',
            'role' => 'peserta',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }
}
