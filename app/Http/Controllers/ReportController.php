<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ReportController extends Controller
{
    private const LISTING_REASONS = ['scam', 'prohibited', 'misleading', 'other'];
    private const USER_REASONS = ['scam', 'harassment', 'other'];

    public function createListing(Request $request, Listing $listing)
    {
        abort_if($listing->seller_id === $request->user()->id, 403);

        return view('reports.create', [
            'heading' => 'Report this listing',
            'subheading' => $listing->title,
            'action' => route('reports.listing.store', $listing),
            'cancel' => route('listings.show', $listing),
            'reasons' => Arr::only(Report::REASONS, self::LISTING_REASONS),
        ]);
    }

    public function storeListing(Request $request, Listing $listing)
    {
        $reporter = $request->user();
        abort_if($listing->seller_id === $reporter->id, 403);

        $data = $request->validate([
            'reason' => ['required', 'in:' . implode(',', self::LISTING_REASONS)],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $alreadyReported = Report::where('reporter_id', $reporter->id)
            ->where('listing_id', $listing->id)
            ->where('status', 'open')
            ->exists();

        if (! $alreadyReported) {
            Report::create([
                'reporter_id' => $reporter->id,
                'reported_user_id' => $listing->seller_id,
                'listing_id' => $listing->id,
                'listing_title' => $listing->title,
                'reason' => $data['reason'],
                'details' => $data['details'] ?? null,
            ]);
        }

        return redirect()->route('listings.show', $listing)
            ->with('status', 'Thank you. Our team will review your report.');
    }

    public function createUser(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 403);

        return view('reports.create', [
            'heading' => 'Report this member',
            'subheading' => $user->display_name,
            'action' => route('reports.user.store', $user),
            'cancel' => route('members.show', $user),
            'reasons' => Arr::only(Report::REASONS, self::USER_REASONS),
        ]);
    }

    public function storeUser(Request $request, User $user)
    {
        $reporter = $request->user();
        abort_if($user->id === $reporter->id, 403);

        $data = $request->validate([
            'reason' => ['required', 'in:' . implode(',', self::USER_REASONS)],
            'details' => ['nullable', 'string', 'max:1000'],
        ]);

        $alreadyReported = Report::where('reporter_id', $reporter->id)
            ->where('reported_user_id', $user->id)
            ->whereNull('listing_id')
            ->where('status', 'open')
            ->exists();

        if (! $alreadyReported) {
            Report::create([
                'reporter_id' => $reporter->id,
                'reported_user_id' => $user->id,
                'reason' => $data['reason'],
                'details' => $data['details'] ?? null,
            ]);
        }

        return redirect()->route('members.show', $user)
            ->with('status', 'Thank you. Our team will review your report.');
    }
}