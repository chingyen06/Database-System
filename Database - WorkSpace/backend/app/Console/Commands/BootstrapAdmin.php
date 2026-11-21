<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\User;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class BootstrapAdmin extends Command
{
    protected $signature = 'admin:bootstrap';
    
    protected $description = 'First super Admin, then MFA setting';

    public function handle()
    {
        if(! $this->input->isInteractive()){
            $this->error('此指令需以互動方式進行');
            return self::FAILURE;
        }

        if(Admin::query()->exists()){
            $this->error('已有Admin資料，無法再建立First Admin');
            $this->line('本指令不會修改既有帳號、密碼、MFA');

            return self::FAILURE;
        }

        $email = trim((string) $this->ask(
            'Admin email',
            'admin1@example.com'
        ));

        $name = trim((string) $this->ask(
            'Admin name',
            'Admin'
        ));

        $password = $this->secret('password(至少 12 字，最多 72 bytes)');
        $confirmation = $this->secret('再次輸入密碼');

        $validator = Validator::make([
            'email' => $email,
            'name' => $name,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users, email',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'password' => [
                'bail',
                'required',
                'string',
                'min:12',
                'confirmed',
                function(string $attribute, mixed $value, Closure $fail): variant_mod{
                    if(string($value) > 72){
                        $fail('密碼不得超過 72 bytes');
                    }

                    if(str_contains($value, '\0')){
                        $fail('密碼包含不允許的字元');
                    }
                },
            ],
        ], [
            'email.required' => '請輸入 email',
            'email.email' => 'email 格式不正確',
            'email.unique' => '此 email 已存在，不能覆蓋或提升既有帳號',
            'name.required' => '請輸入管理員名稱',
            'password.required' => '請輸入密碼',
            'password.min' => '密碼至少需要 12 字',
            'password.confirmed' => '兩次輸入的密碼不一致',
        ]);

        if($validator->fails()){
            foreach($validator->error()->all() as $message){
                $this->error($message);
            }
            return self::FAILURE;
        }

        try {
            $user = DB::transaction(function () use (
                $email,
                $name,
                $password
            ): User{
                DB::select('SELECT pg_advisory_xact_lock(726301, 1)');

                if(Admin::query()->exists()){
                    throw new RuntimeException('已有Admin資料，停止建立');
                }

                $user = User::create([
                    'email' => $email,
                    'password' => $password,
                    'wallet' => 0,
                    'register_date' => now()
                ]);

                $admin = new Admin();
                $admin->name = $name;
                $admin->level = 'super_admin';
                $admin->is_active = true;

                $user->admin()->save($admin);

                return $user;
            });
        }catch (UniqueConstraintViolationException $exception){
            $this->error('資料發生唯一性衝突，建立已回復，未覆蓋既有資料');
            return self::FAILURE;
        }catch(RuntimeException $exception){
            if($exception instanceof \Illuminate\Database\QueryException){
                $this->error('資料庫操作失敗，建立已回復');

                return self::FAILURE;
            }

            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('首位 Super Admin 已建立');

        $this->table(
            ['User ID', 'Email', 'Level', 'MFA'],
            [[
                $user->id,
                $user->email,
                'super_admin',
                '尚未設定',
            ]]
        );

        $this->warn('尚未核發任何 Token; 下一步須完成 MFA 設定');

        return self::SUCCESS;
    }
}
