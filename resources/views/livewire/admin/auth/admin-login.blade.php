<div class="card">
    <h1 class="mb-6 text-center text-xl font-extrabold text-gray-800">تسجيل دخول الإدارة</h1>

    <form wire:submit="login" class="space-y-4">
        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700">اسم المستخدم</label>
            <input type="text" wire:model="username" autofocus class="input-field" autocomplete="username">
            @error('username') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700">كلمة المرور</label>
            <input type="password" wire:model="password" class="input-field" autocomplete="current-password">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" class="btn-primary w-full">
            <span wire:loading.remove>دخول</span>
            <span wire:loading>جارِ التحقق...</span>
        </button>
    </form>
</div>
