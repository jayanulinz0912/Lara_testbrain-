<?php

namespace App\Http\Controllers\Api;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CampaignController extends Controller
{
    // Admin creates campaign for client
    public function store(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only admins can create campaigns.'], 403);
        }

        $request->validate([
            'client_id' => 'required|exists:users,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'platform' => 'required|string|max:255',
            'campaign_objectives' => 'required|string|max:255',
            'planned_reach' => 'required|integer|min:0',
            'description' => 'required|string',
            'report' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'poster' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        // Verify client exists and has client role
        $client = User::find($request->client_id);
        if (!$client->isClient()) {
            return response()->json(['message' => 'Selected user is not a client.'], 400);
        }

        $campaignData = $request->except(['report', 'poster']);
        $campaignData['admin_id'] = $request->user()->id;

        // Handle file uploads
        if ($request->hasFile('report')) {
            $campaignData['report_file'] = $request->file('report')->store('reports', 'public');
        }

        if ($request->hasFile('poster')) {
            $campaignData['poster_file'] = $request->file('poster')->store('posters', 'public');
        }

        $campaign = Campaign::create($campaignData);

        return response()->json([
            'message' => 'Campaign created successfully and sent for approval',
            'campaign' => $campaign->load(['client', 'admin'])
        ], 201);
    }

    // Superadmin gets all pending campaigns
    public function getPendingCampaigns(Request $request)
    {
        if (!$request->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only superadmins can view pending campaigns.'], 403);
        }

        $campaigns = Campaign::with(['client', 'admin'])
            ->pending()
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($campaigns);
    }

    // Superadmin approves or rejects campaign
    public function updateStatus(Request $request, Campaign $campaign)
    {
        if (!$request->user()->isSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized. Only superadmins can approve/reject campaigns.'], 403);
        }

        $request->validate([
            'status' => 'required|in:approved,rejected',
            'rejection_reason' => 'required_if:status,rejected|string|nullable',
        ]);

        $campaign->update([
            'status' => $request->status,
            'rejection_reason' => $request->rejection_reason,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return response()->json([
            'message' => "Campaign {$request->status} successfully",
            'campaign' => $campaign->load(['client', 'admin', 'reviewer'])
        ]);
    }

    // Client views their approved campaigns
    public function getClientCampaigns(Request $request)
    {
        if (!$request->user()->isClient()) {
            return response()->json(['message' => 'Unauthorized. Only clients can view their campaigns.'], 403);
        }

        $campaigns = Campaign::with(['admin', 'reviewer'])
            ->where('client_id', $request->user()->id)
            ->approved()
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($campaigns);
    }

    // Get single campaign details
    public function show(Request $request, Campaign $campaign)
    {
        $user = $request->user();

        // Authorization check
        if ($user->isClient() && $campaign->client_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($user->isAdmin() && $campaign->admin_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Clients can only see approved campaigns
        if ($user->isClient() && $campaign->status !== 'approved') {
            return response()->json(['message' => 'Campaign not found'], 404);
        }

        return response()->json($campaign->load(['client', 'admin', 'reviewer']));
    }

    // Admin views their created campaigns
    public function getAdminCampaigns(Request $request)
    {
        if (!$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $campaigns = Campaign::with(['client', 'reviewer'])
            ->where('admin_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($campaigns);
    }
}