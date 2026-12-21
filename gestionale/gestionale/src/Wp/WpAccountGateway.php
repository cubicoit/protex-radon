<?php
namespace Gestionale\Wp;

use Gestionale\Application\AccountGateway;

/** Crea e gestisce gli account usando gli utenti di WordPress (ruolo "gst_cliente"). */
final class WpAccountGateway implements AccountGateway
{
    public function emailInUso(string $email): bool
    {
        return email_exists($email) !== false || username_exists($email) !== false;
    }

    public function creaAccountCliente(string $email, string $nome): array
    {
        $password = wp_generate_password(14, true, false);
        $userId = wp_insert_user([
            'user_login'           => $email,
            'user_email'           => $email,
            'user_pass'            => $password,
            'display_name'         => $nome,
            'role'                 => Auth::RUOLO_CLIENTE,
            'show_admin_bar_front' => 'false',
        ]);
        if (is_wp_error($userId)) {
            throw new \RuntimeException($userId->get_error_message());
        }
        return ['userId' => (int) $userId, 'password' => $password];
    }

    public function reimpostaPassword(int $userId): string
    {
        $password = wp_generate_password(14, true, false);
        wp_set_password($password, $userId);
        return $password;
    }

    public function eliminaAccount(int $userId): void
    {
        if (!function_exists('wp_delete_user')) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
        }
        wp_delete_user($userId);
    }
}
