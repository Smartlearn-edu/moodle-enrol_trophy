<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Language strings for enrol_trophy (ES).
 *
 * @package    enrol_trophy
 * @copyright  2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activity_reward_amount'] = 'Puntos / recompensa por completar la actividad';
$string['activity_reward_amount_help'] = 'Déjalo vacío para heredar el valor del curso o del sitio. Introduce 0 para desactivar explícitamente las recompensas en esta actividad, o un número positivo para sobrescribir.';
$string['activity_rewards_heading'] = 'Recompensas Trophy';
$string['amount'] = 'Cantidad';
$string['availablepoints_category'] = 'Tus puntos disponibles en {$a->category}: <strong>{$a->points} Puntos</strong>';
$string['badge_hold'] = 'Solo requisito (Sin descuento)';
$string['badge_hold_short'] = 'Verificación';
$string['badge_spend'] = 'Descuenta saldo';
$string['cachedef_currency_meta'] = 'Metadatos de monedas de Trofeos e iconos personalizados';
$string['canntenrolearly'] = 'Aún no puedes matricularte; la matriculación comienza el {$a}.';
$string['canntenrollate'] = 'Ya no puedes matricularte, ya que el plazo finalizó el {$a}.';
$string['cantenrol'] = 'La matriculación está deshabilitada o inactiva';
$string['categorybalances'] = 'Saldos por categoría';
$string['confirmenrolment'] = 'Confirmar matriculación';
$string['confirmenrolmenthold'] = '¿Matricularse usando {$a} como requisito previo retenido? Tu saldo NO se descontará.';
$string['confirmenrolmentspend'] = '¿Estás seguro de que deseas gastar {$a} para matricularte en este curso?';
$string['consumptionmode'] = 'Comportamiento de consumo';
$string['consumptionmode_auto'] = 'Automático inteligente (Gastar consumibles / Retener credenciales)';
$string['consumptionmode_help'] = 'Automático inteligente: Gasta Puntos al matricularse y mantiene los Trofeos como requisito sin descontarlos. Gastar: Siempre descuenta el saldo requerido. Retención: Verifica que el estudiante posea el saldo requerido sin descontar nada.';
$string['consumptionmode_hold'] = 'Requisito de retención (Verificar saldo sin descontar)';
$string['consumptionmode_spend'] = 'Gastar (Descontar del saldo de la billetera)';
$string['consumptionnotice_hold'] = 'Solo verificación de requisito previo: tu saldo de billetera no se descontará.';
$string['consumptionnotice_spend'] = 'Al matricularte se descontará el saldo requerido de tu billetera.';
$string['cost'] = 'Coste:';
$string['costmode'] = 'Modo de requisito de matrícula';
$string['costmode_help'] = 'Elige si los estudiantes desbloquean este curso usando Puntos o Trofeos de su Billetera Global.';
$string['costmode_medal'] = '🏆 Solo Trofeo / Medalla';
$string['costmode_points'] = '🪙 Solo puntos';
$string['course_ranks'] = 'Clasificación del curso';
$string['credit_rewards_hdr'] = 'Recompensas por finalización del curso (Puntos y Trofeos)';
$string['creditfieldname'] = 'Nombre del campo de perfil de trofeos';
$string['creditfieldname_desc'] = 'Nombre del campo de perfil de usuario que almacena el valor de puntos/trofeos (ejemplo: my_trophy)';
$string['creditmanagement'] = 'Gestión de Trofeos y Puntos';
$string['creditrequired'] = 'Puntos requeridos';
$string['creditrequired_help'] = 'Número de puntos requeridos para matricularse en este curso.';
$string['creditsupdated'] = 'Los saldos de los usuarios se han actualizado correctamente';
$string['creditsystem_settings'] = 'Configuración del Sistema de Trofeos';
$string['currencytype'] = 'Moneda / Premio';
$string['default_consumptionmode'] = 'Comportamiento de consumo predeterminado';
$string['default_consumptionmode_desc'] = 'Elige si la matrícula descuenta las monedas de la billetera, las verifica como requisito previo sin descontar (Retención), o decide automáticamente según el tipo de moneda.';
$string['defaultnotification'] = 'No tienes suficientes puntos/trofeos para matricularte en este curso. Requerido: {$a->required}, Disponible: {$a->available}';
$string['defaultrole'] = 'Asignación de rol por defecto';
$string['defaultrole_desc'] = 'Seleccione el rol que se asignará a los usuarios durante la matriculación por trofeos';
$string['earnedon'] = 'Obtenido el';
$string['enable_how_to_earn'] = 'Mostrar sugerencias para ganar en cursos bloqueados';
$string['enable_how_to_earn_desc'] = 'Sugerir cursos visibles y no completados donde ganar el saldo faltante al ver una puerta bloqueada.';
$string['enable_leaderboard'] = 'Habilitar clasificaciones (opcional)';
$string['enable_leaderboard_desc'] = 'Cuando está habilitado, los estudiantes pueden ver los rankings de curso, categoría y programa. Desactivado por defecto por privacidad.';
$string['engagement_heading'] = 'Niveles, clasificaciones y descubrimiento';
$string['engagement_heading_desc'] = 'Configura niveles de XP no decrecientes, clasificaciones opcionales y sugerencias para ganar saldo.';
$string['enrolenddate'] = 'Fecha límite';
$string['enrolenddate_help'] = 'Si está habilitado, los usuarios sólo podrán matricularse hasta esta fecha.';
$string['enrolenddaterror'] = 'La fecha límite de matriculación no puede ser anterior a la fecha de inicio';
$string['enrolledholdwithmedal'] = '¡Matriculado/a con éxito! Requisito verificado: {$a->medal} en {$a->category} (saldo no descontado).';
$string['enrolledholdwithpoints'] = '¡Matriculado/a con éxito! Requisito verificado: {$a->points} puntos en {$a->category} (saldo no descontado).';
$string['enrolledwithmedal'] = 'Matriculado/a con éxito utilizando {$a->medal} en {$a->category}.';
$string['enrolledwithpoints'] = 'Matriculado/a con éxito utilizando {$a->points} puntos en {$a->category}.';
$string['enrolperiod'] = 'Duración de la matrícula';
$string['enrolperiod_desc'] = 'Duración predeterminada de la validez de la matrícula. Si se establece en cero, la duración será ilimitada por defecto.';
$string['enrolperiod_help'] = 'Período de tiempo en el que la matrícula es válida, comenzando desde el momento en que el usuario se matricula. Si está deshabilitado, la duración de la matrícula será ilimitada.';
$string['enrolstartdate'] = 'Fecha de inicio';
$string['enrolstartdate_help'] = 'Si está habilitado, los usuarios sólo podrán matricularse a partir de esta fecha.';
$string['enrolwithmedal'] = 'Matricularse con {$a}';
$string['enrolwithpoints'] = 'Matricularse con {$a} puntos';
$string['event_balance_adjusted'] = 'Saldo de billetera de Trofeos ajustado';
$string['event_course_unlocked'] = 'Curso desbloqueado mediante puerta Trofeo';
$string['event_reward_awarded'] = 'Recompensa de finalización de Trofeos otorgada';
$string['expiredaction'] = 'Acción al expirar la matrícula';
$string['expiredaction_help'] = 'Seleccione la acción a realizar cuando expire la matrícula del usuario. Tenga en cuenta que algunos datos y configuraciones del usuario se eliminan del curso durante la baja.';
$string['expirynotify'] = 'Notificar al usuario sobre la expiración de la matrícula';
$string['expirynotify_help'] = 'Este ajuste determina si se envían mensajes de notificación de expiración.';
$string['expirynotifyall'] = 'Matriculador y usuario matriculado';
$string['expirynotifyenroller'] = 'Sólo matriculador';
$string['givemedal'] = 'Otorgar Trofeo / Medalla al finalizar';
$string['givemedal_help'] = 'Si está habilitado, los estudiantes recibirán un trofeo, medalla o mérito al completar este curso.';
$string['givepoints'] = 'Otorgar puntos al finalizar';
$string['givepoints_help'] = 'Si está habilitado, los estudiantes recibirán puntos automáticamente al completar este curso.';
$string['globalcategory'] = 'Universal / Global';
$string['howtoearn_heading'] = 'Completa uno de estos cursos para ganar más:';
$string['in_category'] = 'en {$a}';
$string['insufficientbalance'] = 'Saldo insuficiente';
$string['insufficientbalancedetail'] = 'Necesitas {$a->required} para matricularte en este curso. Actualmente tienes {$a->available}.';
$string['insufficientmedal'] = 'Necesitas {$a->name} en {$a->category}. Tu saldo disponible es de {$a->available}.';
$string['insufficientpoints'] = 'Necesitas {$a->required} puntos en {$a->category}. Tu saldo disponible es de {$a->available} puntos.';
$string['leaderboard_disabled_notice'] = 'Las clasificaciones están deshabilitadas actualmente por el administrador.';
$string['ledger_action'] = 'Acción';
$string['ledger_action_activity_reward'] = 'Recompensa de actividad';
$string['ledger_action_admin_adjust'] = 'Ajuste administrativo';
$string['ledger_action_course_reward'] = 'Recompensa de curso';
$string['ledger_action_enrol_hold_unlock'] = 'Desbloqueo de curso (Requisito)';
$string['ledger_action_enrol_spend'] = 'Matrícula de curso (Gasto)';
$string['ledger_action_retro_sync'] = 'Sincronización retroactiva';
$string['ledger_balanceafter'] = 'Saldo resultante';
$string['ledger_currency'] = 'Moneda';
$string['ledger_date'] = 'Fecha';
$string['ledger_delta'] = 'Cambio';
$string['ledger_empty'] = 'No se encontraron transacciones en el libro contable.';
$string['ledger_reason'] = 'Notas';
$string['ledger_reason_placeholder'] = 'Justificación opcional de auditoría';
$string['ledger_tab'] = 'Libro de Transacciones';
$string['level_badge'] = 'Nivel {$a}';
$string['level_label'] = 'Nivel';
$string['longtimenosee'] = 'Dar de baja a usuarios inactivos después de';
$string['longtimenosee_help'] = 'Si los usuarios no han accedido a un curso durante mucho tiempo, se les da de baja automáticamente. Este parámetro especifica ese límite de tiempo.';
$string['maxenrolled'] = 'Número máximo de usuarios matriculados';
$string['maxenrolled_help'] = 'Especifica el número máximo de usuarios que pueden matricularse por trofeos. 0 significa sin límite.';
$string['maxenrolledreached'] = 'Ya se ha alcanzado el número máximo de usuarios permitido para matricularse.';
$string['medal_trophy'] = '🏆 Trofeo';
$string['medalrequired'] = 'Trofeos / Medallas requeridos';
$string['medalrequired_help'] = 'Número de trofeos o medallas requeridos para matricularse en este curso.';
$string['medalreward'] = 'Cantidad otorgada';
$string['medalreward_help'] = 'Número de trofeos o medallas otorgados (generalmente de 1 a 10).';
$string['messageprovider:course_completion_reward'] = 'Notificaciones de recompensas por finalización de curso';
$string['more_needed'] = 'Faltan {$a}';
$string['mywallet'] = 'Mis Recompensas y Trofeos';
$string['newenrols'] = 'Permitir nuevas matrículas';
$string['newenrols_desc'] = 'Permitir que los usuarios se matriculen por trofeos en nuevos cursos de forma predeterminada.';
$string['newenrols_help'] = 'Este ajuste determina si un usuario puede matricularse en este curso.';
$string['no_almost_courses'] = 'No hay cursos con al menos 50% de progreso para desbloquear.';
$string['no_ranks_yet'] = 'Aún no hay XP calificado para este alcance.';
$string['no_ready_courses'] = 'No hay más cursos listos para desbloquear con tu saldo actual.';
$string['nocreditinstance'] = 'No se encontró ningún método de matriculación por trofeos activo en {$a}.';
$string['nopastcompletions'] = 'Todas las finalizaciones de cursos anteriores ya están sincronizadas.';
$string['norewardsyet'] = '¡Aún no has ganado recompensas! Completa cursos para ganar puntos y trofeos.';
$string['notificationtext'] = 'Texto de notificación';
$string['notificationtext_desc'] = 'Texto que se mostrará a los usuarios cuando no tengan suficientes puntos o trofeos para matricularse';
$string['nousersmatching'] = 'No se encontraron usuarios que coincidan con \'{$a}\'';
$string['operation'] = 'Operación:';
$string['password'] = 'Clave de matriculación';
$string['password_help'] = 'Una clave de matriculación permite restringir el acceso al curso únicamente a quienes conocen la clave.

Si el campo se deja en blanco, cualquier usuario puede matricularse en el curso.

Si se especifica una clave de matriculación, cualquier usuario que intente matricularse deberá proporcionarla. Tenga en cuenta que un usuario solo debe proporcionar la clave UNA VEZ, al matricularse.';
$string['passwordinvalid'] = 'Clave de matriculación incorrecta, inténtelo de nuevo';
$string['passwordreq'] = 'Requerir clave de matriculación';
$string['passwordreq_help'] = 'Si está habilitado, los usuarios deben ingresar la clave de matriculación antes de poder matricularse.';
$string['pastcompletionssynced'] = '¡Detectamos {$a->rewardscount} finalización(es) de cursos anteriores y añadimos tus recompensas a tu billetera!';
$string['pluginname'] = 'Matriculación por trofeos y puntos';
$string['pluginname_desc'] = 'Permite a los estudiantes ganar Puntos y Trofeos al completar cursos y actividades en una Billetera Global unificada y usarlos para matricularse en cursos.';
$string['pointreward'] = 'Puntos otorgados';
$string['pointreward_help'] = 'Número de puntos otorgados al estudiante al completar este curso.';
$string['points_label'] = 'Puntos';
$string['preview_and_enrol'] = 'Vista previa y matrícula';
$string['privacy:metadata:enrol_trophy_balances'] = 'Almacena los saldos de puntos y trofeos de los usuarios delimitados por categorías de cursos.';
$string['privacy:metadata:enrol_trophy_balances:balance'] = 'El saldo actual de puntos o trofeos.';
$string['privacy:metadata:enrol_trophy_balances:categoryid'] = 'El ID de la categoría de cursos (0 para saldo universal global).';
$string['privacy:metadata:enrol_trophy_balances:currencytype'] = 'El tipo de moneda o premio (puntos o tipo de medalla/trofeo).';
$string['privacy:metadata:enrol_trophy_balances:timemodified'] = 'La marca de tiempo de la última modificación del saldo.';
$string['privacy:metadata:enrol_trophy_balances:userid'] = 'El ID del usuario cuyo saldo está registrado.';
$string['privacy:metadata:enrol_trophy_ledger'] = 'Almacena un libro mayor inmutable de doble entrada con cada crédito, débito, verificación de retención, reembolso y ajuste administrativo.';
$string['privacy:metadata:enrol_trophy_ledger:action'] = 'El tipo de acción que generó el registro.';
$string['privacy:metadata:enrol_trophy_ledger:actorid'] = 'El ID del usuario que inició la acción (o 0 para el sistema).';
$string['privacy:metadata:enrol_trophy_ledger:balanceafter'] = 'El saldo resultante inmediatamente después de la transacción.';
$string['privacy:metadata:enrol_trophy_ledger:categoryid'] = 'El ID de la categoría afectada (0 para Global).';
$string['privacy:metadata:enrol_trophy_ledger:component'] = 'El componente del plugin que registró la entrada.';
$string['privacy:metadata:enrol_trophy_ledger:currencytype'] = 'La clave de moneda afectada por esta transacción.';
$string['privacy:metadata:enrol_trophy_ledger:delta'] = 'El cambio con signo aplicado al saldo de la categoría.';
$string['privacy:metadata:enrol_trophy_ledger:reason'] = 'Notas o justificación opcional de auditoría registradas.';
$string['privacy:metadata:enrol_trophy_ledger:referenceid'] = 'El ID del curso o instancia de matrícula relacionada.';
$string['privacy:metadata:enrol_trophy_ledger:timecreated'] = 'La marca de tiempo cuando se creó la entrada contable.';
$string['privacy:metadata:enrol_trophy_ledger:userid'] = 'El ID del usuario cuya billetera registró la transacción.';
$string['privacy:metadata:enrol_trophy_rewards'] = 'Almacena los registros de recompensas por finalización de curso para evitar duplicados y mantener el historial.';
$string['privacy:metadata:enrol_trophy_rewards:categoryid'] = 'El ID de la categoría de curso donde se depositó la recompensa.';
$string['privacy:metadata:enrol_trophy_rewards:courseid'] = 'El ID del curso completado.';
$string['privacy:metadata:enrol_trophy_rewards:credits'] = 'La cantidad de puntos o trofeos otorgados.';
$string['privacy:metadata:enrol_trophy_rewards:cyclekey'] = 'La clave del ciclo de recurrencia bajo el cual se otorgó la recompensa.';
$string['privacy:metadata:enrol_trophy_rewards:medaltype'] = 'El tipo específico de medalla o trofeo otorgado.';
$string['privacy:metadata:enrol_trophy_rewards:rewardtype'] = 'El tipo de moneda de recompensa (puntos o medalla).';
$string['privacy:metadata:enrol_trophy_rewards:ruleid'] = 'El ID de la regla granular que otorgó la recompensa (0 para recompensa base del curso).';
$string['privacy:metadata:enrol_trophy_rewards:timecreated'] = 'La marca de tiempo en la que se emitió la recompensa.';
$string['privacy:metadata:enrol_trophy_rewards:userid'] = 'El ID del usuario que recibió la recompensa de finalización.';
$string['privacy:metadata:profilefield'] = 'El plugin de matriculación por trofeos almacena y modifica los puntos y trofeos de los usuarios en campos de perfil personalizados y tablas de billeteras de categorías.';
$string['pro_and_more'] = 'Y mucho más — con una actualización directa en 1 clic que conserva automáticamente todos tus puntos, trofeos y reglas.';
$string['pro_cmp_activity_points_feat'] = 'Puntos por Actividad (modedit.php)';
$string['pro_cmp_admin_ledger_feat'] = 'Libro Mayor de Administración del Sitio';
$string['pro_cmp_backup_privacy_feat'] = 'Copia de Seguridad, Restauración y Privacidad RGPD';
$string['pro_cmp_bridges_feat'] = 'Puentes Open Badges 3.0 y Competencias';
$string['pro_cmp_col_feature'] = 'Característica';
$string['pro_cmp_col_free'] = 'Gratis';
$string['pro_cmp_col_pro'] = '⭐ Pro';
$string['pro_cmp_commerce_feat'] = 'Paquetes de Créditos y Pago Mixto (core_payment)';
$string['pro_cmp_course_rewards_feat'] = 'Recompensas al Completar Curso';
$string['pro_cmp_credithours_feat'] = 'Horas de Crédito Académico';
$string['pro_cmp_credithours_pro'] = '✓ Registro Decimal (ej. 1.5, 3.0)';
$string['pro_cmp_currencies_feat'] = 'Monedas';
$string['pro_cmp_currencies_free'] = '2 (Puntos y Trofeo)';
$string['pro_cmp_currencies_pro'] = 'Ilimitadas + 7 Preajustes e Iconos Propios';
$string['pro_cmp_gates_feat'] = 'Accesos de Matriculación';
$string['pro_cmp_gates_free'] = 'Puntos o Trofeo';
$string['pro_cmp_gates_pro'] = 'Puntos, Trofeo, Horas de Crédito, Cualquiera y Ambos';
$string['pro_cmp_leaderboards_feat'] = 'Clasificaciones';
$string['pro_cmp_leaderboards_free'] = 'Solo por Curso';
$string['pro_cmp_leaderboards_pro'] = 'Curso, Categoría, Programa y Cohorte + Reinicios';
$string['pro_cmp_levels_feat'] = 'Niveles y Barra de XP';
$string['pro_cmp_levels_free'] = 'Fijo (7 Niveles)';
$string['pro_cmp_levels_pro'] = 'Umbrales y Títulos Personalizados';
$string['pro_cmp_mobile_feat'] = 'Soporte para la App Moodle';
$string['pro_cmp_mobile_pro'] = '✓ Habilitado (Completo Pro)';
$string['pro_cmp_modes_feat'] = 'Modos de Consumo (Gastar / Retener / Auto)';
$string['pro_cmp_no'] = '—';
$string['pro_cmp_pathways_feat'] = 'Árboles Visuales de Rutas';
$string['pro_cmp_refunds_feat'] = 'Reembolsos Automáticos por Baja';
$string['pro_cmp_refunds_pro'] = '✓ % Configurable y Plazo de Gracia';
$string['pro_cmp_retrosync_feat'] = 'Sincronización Retroactiva';
$string['pro_cmp_retrosync_free'] = 'Manual (Curso / Usuario)';
$string['pro_cmp_retrosync_pro'] = 'Manual + Sincronización Nocturna Automática';
$string['pro_cmp_rule_builder_feat'] = 'Constructor de 5 Disparadores y Enfriamiento';
$string['pro_cmp_rule_builder_pro'] = '✓ Reglas Ilimitadas';
$string['pro_cmp_site_defaults_feat'] = 'Valores Globales y Matriz de Actividades';
$string['pro_cmp_student_wallet_feat'] = 'Billetera, Descubrimiento y Libro Mayor Personal';
$string['pro_cmp_transcript_feat'] = 'Expedientes Oficiales en PDF con QR';
$string['pro_cmp_unlimited'] = '✓ Ilimitado';
$string['pro_cmp_verify_feat'] = 'Portal de Verificación HMAC y LinkedIn';
$string['pro_cmp_wallet_scope_feat'] = 'Alcance de la Billetera';
$string['pro_cmp_wallet_scope_free'] = 'Solo Global';
$string['pro_cmp_wallet_scope_pro'] = 'Global + Categoría + Herencia';
$string['pro_cmp_yes'] = '✓ Habilitado';
$string['pro_creator_credit'] = 'Desarrollado por SmartLearn Education';
$string['pro_cta_button'] = 'Explorar Trophy Pro';
$string['pro_hero_subtitle'] = 'Desbloquea economías multicategoría, credenciales académicas verificables, reglas automatizadas y comercio integrado.';
$string['pro_hero_title'] = 'Haz mucho más con Trophy Enrolment Pro';
$string['pro_menu_item'] = '⭐ Trophy Pro';
$string['pro_page_title'] = 'Trophy Enrolment Pro';
$string['pro_sec_automation_eyebrow'] = 'AUTOMATIZACIÓN Y PARTICIPACIÓN';
$string['pro_sec_automation_title'] = 'Escala la motivación en todo tu sitio';
$string['pro_sec_credentials_eyebrow'] = 'CREDENCIALES Y COMERCIO';
$string['pro_sec_credentials_title'] = 'Reconocimiento verificable y pagos híbridos';
$string['pro_sec_economy_eyebrow'] = 'ECONOMÍA Y ALCANCE';
$string['pro_sec_economy_title'] = 'Economías de aprendizaje flexibles y multimoneda';
$string['requirepassword'] = 'Requerir clave de matriculación';
$string['requirepassword_desc'] = 'Requerir clave de matriculación en nuevos cursos y evitar que se elimine de los cursos existentes.';
$string['reward'] = 'Recompensa';
$string['rewarddigestnotification_body'] = '¡Felicitaciones {$a->user}!

Has completado con éxito el curso \'{$a->course}\' y has ganado las siguientes recompensas:

{$a->breakdown}';
$string['rewarddigestnotification_small'] = 'Recompensas obtenidas en {$a->course}: {$a->summary}';
$string['rewarddigestnotification_subject'] = 'Recompensas obtenidas por completar {$a->course}: {$a->summary}';
$string['rewardhistory'] = 'Historial de Recompensas y Logros';
$string['rewardmedalnotification_body'] = '¡Felicitaciones {$a->user}!

Has completado con éxito el curso \'{$a->course}\' y has ganado {$a->medal} en {$a->category}.

Tu nuevo saldo en {$a->category} es: {$a->balance}.';
$string['rewardmedalnotification_small'] = '¡Has ganado {$a->medal} en {$a->category} por completar {$a->course}!';
$string['rewardmedalnotification_subject'] = '¡Has ganado {$a->medal} en {$a->category} por completar {$a->course}!';
$string['rewardnotification_body'] = '¡Felicitaciones {$a->user}!

Has completado con éxito el curso \'{$a->course}\' y has ganado {$a->credits} puntos en {$a->category}.

Tu nuevo saldo en {$a->category} es: {$a->balance} puntos.';
$string['rewardnotification_small'] = '¡Has ganado {$a->credits} puntos en {$a->category} por completar {$a->course}!';
$string['rewardnotification_subject'] = '¡Has ganado {$a->credits} puntos en {$a->category} por completar {$a->course}!';
$string['rule_requirepass'] = 'Requerir calificación aprobatoria (cuando se soporte)';
$string['searchbyname'] = 'Buscar por nombre, usuario, correo...';
$string['searchusers'] = 'Buscar usuarios';
$string['sendcoursewelcomemessage'] = 'Enviar mensaje de bienvenida al curso';
$string['sendcoursewelcomemessage_help'] = 'Cuando un usuario se matricula en un curso, se le puede enviar un correo electrónico de bienvenida.';
$string['set'] = 'Establecer valor';
$string['settings_general'] = 'Configuración general';
$string['status'] = 'Habilitar método de matriculación por trofeos';
$string['status_desc'] = 'Permitir a los usuarios matricularse por trofeos en los cursos de forma predeterminada.';
$string['status_help'] = 'Este ajuste determina si los usuarios pueden matricularse en los cursos mediante el pago de trofeos/puntos.';
$string['subtract'] = 'Restar';
$string['synccompletions_btn'] = 'Sincronizar finalizaciones anteriores ahora';
$string['synccompletions_desc'] = 'Analiza las finalizaciones anteriores de este curso y otorga automáticamente los Puntos y Trofeos a los estudiantes que lo completaron antes de configurar las recompensas.';
$string['synccompletions_hdr'] = 'Sincronización retroactiva de recompensas por cursos completados';
$string['synccompletions_result_free'] = 'Sincronización completada: {$a->userscount} estudiante(s) recompensado(s) ({$a->rewardscount} entrega(s), {$a->totalpoints} puntos y {$a->totalmedals} trofeos).';
$string['syncnow_btn'] = 'Sincronizar finalizaciones';
$string['tab_almost_there'] = 'Casi listo';
$string['tab_ready_unlock'] = 'Listos para desbloquear';
$string['task_sync_enrolments'] = 'Procesar expiraciones de matrícula de Trofeos y limpieza por inactividad';
$string['totalpoints'] = 'Puntos Totales';
$string['totaltrophies'] = 'Trofeos y Premios';
$string['trophy:config'] = 'Configurar instancias de matrícula por trofeos';
$string['trophy:enrolself'] = 'Matricularse en el curso usando trofeos';
$string['trophy:manage'] = 'Gestionar usuarios matriculados';
$string['trophy:unenrol'] = 'Dar de baja a usuarios del curso';
$string['trophy:unenrolself'] = 'Darse de baja del curso';
$string['trophy_plural'] = 'Trofeos';
$string['trophy_singular'] = 'Trofeo';
$string['unknowncategory'] = 'Categoría desconocida';
$string['viewwallet'] = 'Ver Mis Recompensas y Billetera';
$string['walletsummary'] = 'Resumen de billeteras y trofeos';
$string['xp_to_next_level'] = '{$a} XP para el siguiente nivel';
$string['yourbalance'] = 'Tu saldo disponible:';
