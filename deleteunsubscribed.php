<?php
/**
 * Borra de Participants a quienes han pedido la baja (con una fila confirmada
 * en Unsubscriptions).
 *
 * No se borra a nadie que haya votado en una consulta que todavía esté
 * abierta: Voted es lo que impide que vuelva a votar en ella. Se quedará para
 * la siguiente ejecución, cuando la consulta haya terminado.
 *
 * Para cada participante se borran, en una transacción:
 *  - sus filas de Voted (todas de consultas ya cerradas),
 *  - sus filas de Unsubscriptions,
 *  - su fila de Participants (Verifications se borra en cascada).
 *
 * Uso: php deleteunsubscribed.php [--dry-run]
 *   --dry-run  solo muestra a quién se borraría, sin borrar nada.
 */
require_once "utils/dbutils.php";
require_once "utils/logger.php";

if (php_sapi_name () !== "cli"){
    exit (1);
}

$dryrun = in_array ("--dry-run", array_slice ($argv, 1), true);
foreach (array_slice ($argv, 1) as $arg){
    if ($arg !== "--dry-run"){
        echo "Sintaxis: php deleteunsubscribed.php [--dry-run]\n";
        exit (1);
    }
}

/* Participantes con una baja confirmada que siguen en Participants. La 0 es la
   de las pruebas de carga y no se toca nunca. */
const PENDING_SQL = "SELECT DISTINCT p.participantid FROM {Participants} p
    JOIN {Unsubscriptions} u ON u.participantid = p.participantid
    WHERE u.confirmed > 0 AND p.participantid <> 0";

/* Si ha votado en una consulta que no ha terminado. */
const OPEN_VOTE_SQL = "SELECT 1 FROM {Voted} v
    JOIN {Surveys} s ON s.surveyid = v.surveyid
    WHERE v.participantid = :pid AND s.enddate > NOW() LIMIT 1";

/**
 * Borra una participante si sigue teniendo la baja confirmada y no ha votado
 * en una consulta abierta. Las dos condiciones se comprueban dentro de la
 * transacción, con la fila de Participants bloqueada.
 *
 * @return bool true si se ha borrado (o se borraría, con $dryrun).
 */
function deleteUnsubscribed (PDO $db, int $pid, bool $dryrun): bool {
    $db->beginTransaction ();
    try {
        $query = $db->prepare ("SELECT 1 FROM {Participants} WHERE participantid = :pid FOR UPDATE");
        $query->bindParam (":pid", $pid, PDO::PARAM_INT);
        $query->execute ();
        $exists = $query->rowCount () > 0;
        $query->closeCursor ();

        $query = $db->prepare ("SELECT 1 FROM {Unsubscriptions}
            WHERE participantid = :pid AND confirmed > 0 LIMIT 1");
        $query->bindParam (":pid", $pid, PDO::PARAM_INT);
        $query->execute ();
        $unsubscribed = $query->rowCount () > 0;
        $query->closeCursor ();

        $query = $db->prepare (OPEN_VOTE_SQL);
        $query->bindParam (":pid", $pid, PDO::PARAM_INT);
        $query->execute ();
        $openvote = $query->rowCount () > 0;
        $query->closeCursor ();

        if (!$exists || !$unsubscribed || $openvote || $dryrun){
            $db->rollBack ();
            return $exists && $unsubscribed && !$openvote;
        }

        foreach (["{Voted}", "{Unsubscriptions}", "{Participants}"] as $table){
            $query = $db->prepare ("DELETE FROM {$table} WHERE participantid = :pid");
            $query->bindParam (":pid", $pid, PDO::PARAM_INT);
            $query->execute ();
        }
        $db->commit ();
        return true;
    }
    catch (Exception $e){
        if ($db->inTransaction ())
            $db->rollBack ();
        throw $e;
    }
}

try {
    $db = dbConn ();
    $pids = $db->query (PENDING_SQL)->fetchAll (PDO::FETCH_COLUMN);
    $deleted = 0;
    $kept = 0;
    $errors = 0;
    foreach ($pids as $pid){
        $pid = (int) $pid;
        try {
            if (deleteUnsubscribed ($db, $pid, $dryrun)){
                $deleted++;
                if ($dryrun)
                    echo "Se borraría la participante {$pid}\n";
                else
                    logMessage (LOGGER_INFO, "Unsubscribed participant {$pid} deleted");
            }
            else {
                $kept++;
                echo "La participante {$pid} ha votado en una consulta abierta: no se borra\n";
            }
        }
        catch (Exception $e){
            $errors++;
            echo "Error al borrar la participante {$pid}: {$e->getMessage ()}\n";
            logMessage (LOGGER_ERROR, "{$e} when deleting unsubscribed participant {$pid}");
        }
    }
}
catch (Exception $e){
    echo "Error: {$e->getMessage ()}\n";
    logMessage (LOGGER_ERROR, "{$e} when deleting unsubscribed participants");
    exit (1);
}

echo ($dryrun ? "Se borrarían" : "Borradas") . ": {$deleted}. Pendientes por consulta abierta: {$kept}." .
    ($errors > 0 ? " Errores: {$errors}." : "") . "\n";
exit ($errors > 0 ? 1 : 0);
