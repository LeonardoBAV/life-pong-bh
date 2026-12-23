#!/usr/bin/env bash
set -euo pipefail

SSH_KEY="${SSH_KEY:-$HOME/.ssh/id_ed25519}"
REMOTE="root@31.97.246.80"
SSH=(ssh -o BatchMode=yes -o IdentitiesOnly=yes -i "$SSH_KEY")

"${SSH[@]}" "$REMOTE" bash -s << 'EOF'
set -euo pipefail
cd /var/www/life-pong
php artisan tinker --execute='
$admin = App\Models\Usuario::query()->where("admin", true)->orderBy("id")->first();
if ($admin === null) {
    throw new RuntimeException("Nenhum admin encontrado. A limpeza foi interrompida.");
}
Illuminate\Support\Facades\DB::transaction(function () use ($admin): void {
    App\Models\Edicao::query()->delete();
    App\Models\Atleta::query()->delete();
    App\Models\Usuario::query()->whereKeyNot($admin->id)->delete();
    Illuminate\Support\Facades\DB::table("sessions")->delete();
    Illuminate\Support\Facades\DB::table("cache")->delete();
    Illuminate\Support\Facades\DB::table("jobs")->delete();
});
echo "admin_id={$admin->id} email={$admin->email} usuarios=".App\Models\Usuario::query()->count()." atletas=".App\Models\Atleta::query()->count()." edicoes=".App\Models\Edicao::query()->count().PHP_EOL;
'
EOF
