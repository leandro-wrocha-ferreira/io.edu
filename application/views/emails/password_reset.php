<!DOCTYPE html>
<html lang="pt-BR">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Redefinição de senha</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#334155;">
	<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;padding:32px 16px;">
		<tr>
			<td align="center">
				<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
					<tr>
						<td style="padding:28px 32px;background-color:#4f46e5;color:#ffffff;">
							<h1 style="margin:0;font-size:20px;line-height:1.3;font-weight:700;">
								<?= html_escape($institution_name ?? 'IO.EDU') ?>
							</h1>
						</td>
					</tr>
					<tr>
						<td style="padding:32px;">
							<h2 style="margin:0 0 16px 0;font-size:18px;color:#0f172a;">
								Olá, <?= html_escape($user_name ?? 'Usuário') ?>!
							</h2>
							<p style="margin:0 0 16px 0;font-size:15px;line-height:1.6;">
								Recebemos uma solicitação para redefinir a senha da sua conta. Para criar uma nova senha, clique no botão abaixo:
							</p>
							<table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px 0;">
								<tr>
									<td style="border-radius:8px;background-color:#4f46e5;">
										<a href="<?= html_escape($reset_url ?? '') ?>"
										   style="display:inline-block;padding:12px 24px;color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;">
											Redefinir minha senha
										</a>
									</td>
								</tr>
							</table>
							<p style="margin:0 0 12px 0;font-size:13px;line-height:1.5;color:#64748b;">
								Este link é válido por <strong><?= (int) ($expiration_minutes ?? 60) ?> minutos</strong> e pode ser utilizado apenas uma vez.
							</p>
							<p style="margin:0 0 12px 0;font-size:13px;line-height:1.5;color:#64748b;">
								Se você não solicitou a redefinição de senha, ignore este e-mail com segurança.
							</p>
							<p style="margin:0 0 8px 0;font-size:13px;line-height:1.5;color:#64748b;">
								Se o botão não funcionar, copie e cole o endereço abaixo no seu navegador:
							</p>
							<p style="margin:0;font-size:12px;line-height:1.5;word-break:break-all;color:#4f46e5;">
								<?= html_escape($reset_url ?? '') ?>
							</p>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
