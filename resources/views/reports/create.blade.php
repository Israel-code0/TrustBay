<x-public-layout title="Report">
    <div class="max-w-xl mx-auto">
        <h1 class="text-2xl font-bold">{{ $heading }}</h1>
        <p class="text-sm text-gray-600 mb-4">{{ $subheading }}</p>

        @if ($errors->any())
            <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ $action }}" class="bg-white border rounded-lg p-6 space-y-4">
            @csrf

            <div>
                <p class="text-sm font-medium mb-1">What is the problem?</p>
                @foreach ($reasons as $value => $label)
                    <label class="flex items-center gap-2 py-1">
                        <input type="radio" name="reason" value="{{ $value }}" @checked(old('reason') === $value) required>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <div>
                <label class="block text-sm font-medium">Details (optional)</label>
                <textarea name="details" rows="4" maxlength="1000" class="w-full rounded border-gray-300" placeholder="Tell us what happened">{{ old('details') }}</textarea>
            </div>

            <div class="flex items-center gap-4">
                <button class="bg-black text-white px-5 py-2 rounded">Submit report</button>
                <a href="{{ $cancel }}" class="text-sm underline">Cancel</a>
            </div>
        </form>
    </div>
</x-public-layout>