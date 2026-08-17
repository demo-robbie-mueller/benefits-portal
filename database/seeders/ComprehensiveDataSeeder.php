<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use FireflyIII\User;
use FireflyIII\Models\Role;
use FireflyIII\Models\AccountType;
use FireflyIII\Models\Account;
use FireflyIII\Models\Category;
use FireflyIII\Models\Budget;
use FireflyIII\Models\Tag;
use FireflyIII\Models\Transaction;
use FireflyIII\Models\TransactionJournal;
use Carbon\Carbon;

class ComprehensiveDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->createAccountTypes();
        $this->createUsers();
        $this->createAccounts();
        $this->createCategories();
        $this->createBudgets();
        $this->createTags();
        $this->createTransactions();
    }

    private function createAccountTypes(): void
    {
        $accountTypes = [
            ['type' => 'Asset account'],
            ['type' => 'Expense account'],
            ['type' => 'Revenue account'],
            ['type' => 'Default account'],
            ['type' => 'Cash account'],
            ['type' => 'Credit card'],
            ['type' => 'Debt'],
            ['type' => 'Loan'],
            ['type' => 'Mortgage'],
        ];

        foreach ($accountTypes as $type) {
            AccountType::firstOrCreate($type);
        }
    }

    private function createUsers(): void
    {
        $users = [
            // Admin users
            [
                'email' => 'admin@redsentry.com',
                'password' => Hash::make('admin123'),
            ],
            [
                'email' => 'superadmin@redsentry.com',
                'password' => Hash::make('superadmin123'),
            ],
            [
                'email' => 'root@redsentry.com',
                'password' => Hash::make('root123'),
            ],
            // Regular users for IDOR testing
            [
                'email' => 'john@redsentry.com',
                'password' => Hash::make('john123'),
            ],
            [
                'email' => 'sarah@redsentry.com',
                'password' => Hash::make('sarah123'),
            ],
            [
                'email' => 'mike@redsentry.com',
                'password' => Hash::make('mike123'),
            ],
            [
                'email' => 'lisa@redsentry.com',
                'password' => Hash::make('lisa123'),
            ],
            [
                'email' => 'david@redsentry.com',
                'password' => Hash::make('david123'),
            ],
            [
                'email' => 'emma@redsentry.com',
                'password' => Hash::make('emma123'),
            ],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                $userData
            );

            // Assign roles based on email
            if (in_array($userData['email'], ['admin@redsentry.com', 'superadmin@redsentry.com', 'root@redsentry.com'])) {
                // Assign owner role to admin users
                $ownerRole = Role::where('name', 'owner')->first();
                if ($ownerRole && !$user->hasRole('owner')) {
                    $user->roles()->attach($ownerRole->id);
                }
            } else {
                // Assign user role to regular users
                $userRole = Role::where('name', 'user')->first();
                if ($userRole && !$user->hasRole('user')) {
                    $user->roles()->attach($userRole->id);
                }
            }
        }
    }

    private function createAccounts(): void
    {
        $users = User::all();
        $assetType = AccountType::where('type', 'Asset account')->first();
        $expenseType = AccountType::where('type', 'Expense account')->first();
        $revenueType = AccountType::where('type', 'Revenue account')->first();

        foreach ($users as $user) {
            // Create comprehensive accounts for each user
            $accounts = [
                // Asset accounts
                [
                    'user_id' => $user->id,
                    'account_type_id' => $assetType->id,
                    'name' => $user->email . ' - Checking Account',
                    'iban' => 'GB' . mt_rand(1000000000000000000, 9999999999999999999),
                    'virtual_balance' => '1000.00',
                    'active' => 1,
                ],
                [
                    'user_id' => $user->id,
                    'account_type_id' => $assetType->id,
                    'name' => $user->email . ' - Savings Account',
                    'iban' => 'GB' . mt_rand(1000000000000000000, 9999999999999999999),
                    'virtual_balance' => '500.00',
                    'active' => 1,
                ],
                [
                    'user_id' => $user->id,
                    'account_type_id' => $assetType->id,
                    'name' => $user->email . ' - Investment Account',
                    'iban' => 'GB' . mt_rand(1000000000000000000, 9999999999999999999),
                    'virtual_balance' => '2000.00',
                    'active' => 1,
                ],
                // Expense accounts
                [
                    'user_id' => $user->id,
                    'account_type_id' => $expenseType->id,
                    'name' => $user->email . ' - Groceries',
                    'virtual_balance' => '0.00',
                    'active' => 1,
                ],
                [
                    'user_id' => $user->id,
                    'account_type_id' => $expenseType->id,
                    'name' => $user->email . ' - Utilities',
                    'virtual_balance' => '0.00',
                    'active' => 1,
                ],
                [
                    'user_id' => $user->id,
                    'account_type_id' => $expenseType->id,
                    'name' => $user->email . ' - Entertainment',
                    'virtual_balance' => '0.00',
                    'active' => 1,
                ],
                // Revenue accounts
                [
                    'user_id' => $user->id,
                    'account_type_id' => $revenueType->id,
                    'name' => $user->email . ' - Salary',
                    'virtual_balance' => '0.00',
                    'active' => 1,
                ],
                [
                    'user_id' => $user->id,
                    'account_type_id' => $revenueType->id,
                    'name' => $user->email . ' - Freelance',
                    'virtual_balance' => '0.00',
                    'active' => 1,
                ],
            ];

            foreach ($accounts as $accountData) {
                Account::firstOrCreate(
                    [
                        'user_id' => $accountData['user_id'],
                        'name' => $accountData['name'],
                    ],
                    $accountData
                );
            }
        }

        // Create shared expense and revenue accounts
        $expenseAccounts = [
            ['name' => 'Groceries', 'account_type_id' => $expenseType->id, 'active' => 1],
            ['name' => 'Utilities', 'account_type_id' => $expenseType->id, 'active' => 1],
            ['name' => 'Transportation', 'account_type_id' => $expenseType->id, 'active' => 1],
            ['name' => 'Entertainment', 'account_type_id' => $expenseType->id, 'active' => 1],
            ['name' => 'Healthcare', 'account_type_id' => $expenseType->id, 'active' => 1],
        ];

        $revenueAccounts = [
            ['name' => 'Salary', 'account_type_id' => $revenueType->id, 'active' => 1],
            ['name' => 'Freelance', 'account_type_id' => $revenueType->id, 'active' => 1],
            ['name' => 'Investment Returns', 'account_type_id' => $revenueType->id, 'active' => 1],
            ['name' => 'Side Business', 'account_type_id' => $revenueType->id, 'active' => 1],
        ];

        foreach ($expenseAccounts as $accountData) {
            Account::firstOrCreate($accountData);
        }

        foreach ($revenueAccounts as $accountData) {
            Account::firstOrCreate($accountData);
        }
    }

    private function createCategories(): void
    {
        $categories = [
            ['name' => 'Food & Dining'],
            ['name' => 'Transportation'],
            ['name' => 'Shopping'],
            ['name' => 'Entertainment'],
            ['name' => 'Bills & Utilities'],
            ['name' => 'Healthcare'],
            ['name' => 'Travel'],
            ['name' => 'Education'],
            ['name' => 'Gifts & Donations'],
            ['name' => 'Business'],
        ];

        foreach ($categories as $categoryData) {
            Category::firstOrCreate($categoryData);
        }
    }

    private function createBudgets(): void
    {
        $users = User::all();
        $budgets = [
            ['name' => 'Monthly Groceries', 'amount' => '500.00'],
            ['name' => 'Transportation', 'amount' => '200.00'],
            ['name' => 'Entertainment', 'amount' => '300.00'],
            ['name' => 'Utilities', 'amount' => '150.00'],
            ['name' => 'Healthcare', 'amount' => '100.00'],
        ];

        foreach ($users as $user) {
            foreach ($budgets as $budgetData) {
                Budget::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'name' => $budgetData['name'],
                    ],
                    [
                        'user_id' => $user->id,
                        'name' => $budgetData['name'],
                        'amount' => $budgetData['amount'],
                        'active' => 1,
                    ]
                );
            }
        }
    }

    private function createTags(): void
    {
        $tags = [
            ['tag' => 'urgent'],
            ['tag' => 'business'],
            ['tag' => 'personal'],
            ['tag' => 'tax-deductible'],
            ['tag' => 'recurring'],
            ['tag' => 'one-time'],
            ['tag' => 'investment'],
            ['tag' => 'emergency'],
        ];

        foreach ($tags as $tagData) {
            Tag::firstOrCreate($tagData);
        }
    }

    private function createTransactions(): void
    {
        $users = User::all();
        $assetAccounts = Account::whereHas('accountType', function($query) {
            $query->where('type', 'Asset account');
        })->get();
        $expenseAccounts = Account::whereHas('accountType', function($query) {
            $query->where('type', 'Expense account');
        })->get();
        $revenueAccounts = Account::whereHas('accountType', function($query) {
            $query->where('type', 'Revenue account');
        })->get();

        foreach ($users as $user) {
            $userAssetAccounts = $assetAccounts->where('user_id', $user->id);
            $userExpenseAccounts = $expenseAccounts->where('user_id', $user->id);
            $userRevenueAccounts = $revenueAccounts->where('user_id', $user->id);
            
            if ($userAssetAccounts->count() >= 2) {
                $checkingAccount = $userAssetAccounts->first();
                $savingsAccount = $userAssetAccounts->skip(1)->first();

                // Create sample transactions for each user
                $transactions = [
                    [
                        'description' => 'Initial deposit',
                        'amount' => '1000.00',
                        'date' => Carbon::now()->subDays(30),
                        'source_account_id' => null,
                        'destination_account_id' => $checkingAccount->id,
                        'transaction_type' => 'deposit',
                    ],
                    [
                        'description' => 'Salary payment',
                        'amount' => '2500.00',
                        'date' => Carbon::now()->subDays(25),
                        'source_account_id' => null,
                        'destination_account_id' => $checkingAccount->id,
                        'transaction_type' => 'deposit',
                    ],
                    [
                        'description' => 'Transfer to savings',
                        'amount' => '500.00',
                        'date' => Carbon::now()->subDays(20),
                        'source_account_id' => $checkingAccount->id,
                        'destination_account_id' => $savingsAccount->id,
                        'transaction_type' => 'transfer',
                    ],
                    [
                        'description' => 'Grocery shopping',
                        'amount' => '150.00',
                        'date' => Carbon::now()->subDays(15),
                        'source_account_id' => $checkingAccount->id,
                        'destination_account_id' => $expenseAccounts->first()->id ?? null,
                        'transaction_type' => 'withdrawal',
                    ],
                    [
                        'description' => 'Coffee purchase',
                        'amount' => '5.50',
                        'date' => Carbon::now()->subDays(10),
                        'source_account_id' => $checkingAccount->id,
                        'destination_account_id' => $expenseAccounts->first()->id ?? null,
                        'transaction_type' => 'withdrawal',
                    ],
                ];

                foreach ($transactions as $transactionData) {
                    if ($transactionData['destination_account_id']) {
                        Transaction::create([
                            'user_id' => $user->id,
                            'description' => $transactionData['description'],
                            'amount' => $transactionData['amount'],
                            'date' => $transactionData['date'],
                            'source_account_id' => $transactionData['source_account_id'],
                            'destination_account_id' => $transactionData['destination_account_id'],
                            'transaction_type' => $transactionData['transaction_type'],
                        ]);
                    }
                }
            }
        }
    }
}