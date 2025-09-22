<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AssetBorrowTransaction;
use App\Models\User;
use App\Models\Notification;
use App\Models\NotificationType;
use App\Services\SendEmail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CheckValidityDatesCommand extends Command
{
    protected $signature = 'borrow:check-validity-dates';
    protected $description = 'Check borrow transactions with validity date tomorrow and send return reminder emails and notifications';

    public function handle()
    {
        try {
            $tomorrow = Carbon::tomorrow();

            $transactions = AssetBorrowTransaction::with(['user', 'borrowItems.asset'])
                ->where('status', 'Borrowed')
                ->whereDate('validity_date', $tomorrow)
                ->get();

            if ($transactions->isEmpty()) {
                $this->info('No transactions with validity date tomorrow.');
                return;
            }

            $emailService = new SendEmail();
            $notificationType = NotificationType::where('type_name', 'asset_return_reminder')->firstOrCreate([
                'type_name' => 'asset_return_reminder'
            ]);

            foreach ($transactions as $transaction) {
                $borrower = $transaction->user;
                $validityDate = Carbon::parse($transaction->validity_date);

                $borrowedAssets = $transaction->borrowItems->map(function ($item) {
                    return [
                        'name' => $item->asset->name ?? 'N/A',
                        'code' => $item->asset->asset_code ?? 'N/A',
                        'quantity' => $item->quantity
                    ];
                })->toArray();

                // Get all users with roles 'Super Admin' or 'Admin'
                $ccUsers = User::whereHas('role', function ($query) {
                    $query->whereIn('name', ['Super Admin', 'Admin']);
                })->pluck('email')->toArray();

                // Create notification for borrower and CC users
                $notification = Notification::create([
                    'message' => "Asset return reminder for borrow code {$transaction->borrow_code}, due tomorrow, {$validityDate->format('F j, Y')}.",
                    'type_id' => $notificationType->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Attach notification to borrower
                $borrower->notifications()->attach($notification->id, [
                    'is_read' => false,
                    'notified_at' => now(),
                ]);

                // Attach notification to Super Admin and Admin users
                $ccUsersModels = User::whereIn('email', $ccUsers)->get();
                foreach ($ccUsersModels as $ccUser) {
                    $ccUser->notifications()->attach($notification->id, [
                        'is_read' => false,
                        'notified_at' => now(),
                    ]);
                }

                // Send email
                $emailService->send(
                    $borrower->email,
                    "Asset Return Reminder: {$transaction->borrow_code}",
                    ['emails.borrow-return-reminder', [
                        'userName' => $borrower->name,
                        'borrowCode' => $transaction->borrow_code,
                        'validityDate' => $validityDate,
                        'borrowedAssets' => $borrowedAssets
                    ]],
                    $ccUsers,
                    null,
                    null,
                    false
                );

                $this->info("Sent return reminder and notification for borrow code: {$transaction->borrow_code} (expires tomorrow)");
            }

        } catch (\Exception $e) {
            Log::error("Error in CheckValidityDatesCommand: {$e->getMessage()}");
            $this->error("Failed to process validity date checks: {$e->getMessage()}");
        }
    }
}