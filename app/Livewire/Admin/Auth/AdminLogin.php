<?php

namespace App\Livewire\Admin\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin-guest')]
class AdminLogin extends Component
{
    public string $username = '';
    public string $password = '';

    public function login(): void
    {
        $this->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('admin')->attempt([
            'username' => $this->username,
            'password' => $this->password,
            'is_active' => true,
        ])) {
            $this->addError('username', __('Invalid credentials.'));
            return;
        }

        request()->session()->regenerate();

        $this->redirectRoute('admin.overview', navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.auth.admin-login');
    }
}
