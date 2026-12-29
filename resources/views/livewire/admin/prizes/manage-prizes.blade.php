<div>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-extrabold text-gray-800">جوائز: {{ $quiz->title }}</h1>
        <a href="{{ route('admin.quizzes') }}" wire:navigate class="font-semibold text-gray-500">العودة للاختبارات</a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-xl bg-green-50 p-3 text-sm font-semibold text-green-700">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="card">
            <h2 class="mb-4 font-bold text-gray-800">{{ $editingId ? 'تعديل الجائزة' : 'إضافة جائزة' }}</h2>

            <form wire:submit="save" class="space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-gray-700">من مركز</label>
                        <input type="number" wire:model="rank_from" class="input-field">
                        @error('rank_from') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-gray-700">إلى مركز</label>
                        <input type="number" wire:model="rank_to" class="input-field">
                        @error('rank_to') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">اسم الجائزة</label>
                    <input type="text" wire:model="title" class="input-field">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">الوصف</label>
                    <textarea wire:model="description" rows="2" class="input-field"></textarea>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-gray-700">صورة الجائزة</label>
                    <input type="file" wire:model="image" accept="image/*" class="input-field">
                    @error('image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    <div wire:loading wire:target="image" class="mt-1 text-xs text-gray-400">جارِ الرفع...</div>
                    @if ($image)
                        <img src="{{ $image->temporaryUrl() }}" class="mt-2 h-20 w-20 rounded-lg object-cover">
                    @endif
                </div>

                <button type="submit" class="btn-primary w-full">حفظ الجائزة</button>
            </form>
        </div>

        <div class="card">
            <h2 class="mb-4 font-bold text-gray-800">الجوائز الحالية</h2>

            <div class="space-y-3">
                @forelse ($prizes as $prize)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-100 p-3" wire:key="prize-{{ $prize->id }}">
                        <div class="flex items-center gap-3">
                            @if ($prize->image_path)
                                <img src="{{ Storage::url($prize->image_path) }}" class="h-12 w-12 rounded-lg object-cover">
                            @endif
                            <div>
                                <p class="font-semibold text-gray-800">{{ $prize->title }}</p>
                                <p class="text-xs text-gray-400">
                                    المركز {{ $prize->rank_from }}@if($prize->rank_to != $prize->rank_from) - {{ $prize->rank_to }} @endif
                                </p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <button wire:click="edit({{ $prize->id }})" class="min-h-[2.75rem] px-2 text-sm font-semibold text-gray-600">تعديل</button>
                            <button wire:click="delete({{ $prize->id }})" wire:confirm="هل أنت متأكد؟" class="min-h-[2.75rem] px-2 text-sm font-semibold text-red-600">حذف</button>
                        </div>
                    </div>
                @empty
                    <p class="text-center text-gray-400">لا توجد جوائز بعد.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
