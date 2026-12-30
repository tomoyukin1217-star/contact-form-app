<x-app-layout>
    <x-slot name="header">
        <form action="/logout" method="post">
            @csrf
            <button type="submit"
                class="px-5 py-1.5 border border-[#ddd8d3] text-[#c4bab0] bg-white rounded hover:bg-gray-50 transition lowercase text-sm">
                logout
            </button>
        </form>
    </x-slot>

    <div class="p-8 text-center">
        管理画面：認証成功
    </div>
</x-app-layout>