<?php
// Asumiendo que ya tienes la conexión y las librerías cargadas
use PhpOffice\PhpSpreadsheet\IOFactory;

if (isset($_POST['cargar'])) {
    if (isset($_FILES['archivo']) && $_FILES['archivo']['error'] === 0) {
        $archivo = $_FILES['archivo']['tmp_name'];
        $documento = IOFactory::load($archivo);
        $hoja = $documento->getActiveSheet();
        $filas = $hoja->toArray();

        $insertados = 0;
        $fallidos = 0;

        foreach ($filas as $index => $fila) {
            if ($index === 0) continue; // Saltar encabezado
            
            list($dni, $nombres, $apellidos, $correo, $password, $rol) = $fila;

            // Validación básica
            if (!empty($dni) && !empty($nombres) && !empty($apellidos) && !empty($correo) && !empty($password) && !empty($rol)) {
                $dni = trim($dni);
                $nombres = trim($nombres);
                $apellidos = trim($apellidos);
                $correo = trim($correo);

                // 1. Verificar si ya existe el usuario por DNI
                $verificar = $conexion->prepare("SELECT id FROM usuarios WHERE dni = ?");
                $verificar->bind_param("s", $dni);
                $verificar->execute();
                $verificar->store_result();

                if ($verificar->num_rows === 0) {
                    // 2. Insertar en tabla usuarios
                    $password_hash = password_hash($dni, PASSWORD_DEFAULT); // Contraseña igual al DNI
                    $rol = 'docente';
                    
                    $stmt_user = $conexion->prepare("INSERT INTO usuarios (dni, nombres, apellidos, correo, password, rol) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt_user->bind_param("ssssss", $dni, $nombres, $apellidos, $correo, $password_hash, $rol);
                    
                    if ($stmt_user->execute()) {
                        $usuario_id = $stmt_user->insert_id;

                        // 3. Insertar en tabla docentes con todos los campos necesarios
                        $stmt_docente = $conexion->prepare("INSERT INTO docentes (usuario_id, nombres, apellidos, dni, correo) VALUES (?, ?, ?, ?, ?)");
                        $stmt_docente->bind_param("issss", $usuario_id, $nombres, $apellidos, $dni, $correo);
                        
                        if ($stmt_docente->execute()) {
                            $insertados++;
                        } else {
                            $fallidos++;
                            error_log("Error al insertar docente: " . $stmt_docente->error);
                        }
                        $stmt_docente->close();
                    } else {
                        $fallidos++;
                        error_log("Error al insertar usuario: " . $stmt_user->error);
                    }
                    $stmt_user->close();
                } else {
                    $fallidos++;
                    error_log("Usuario con DNI $dni ya existe");
                }
                $verificar->close();
            } else {
                $fallidos++;
                error_log("Fila $index: Datos incompletos");
            }
        }

        // Mensaje de resultado
        echo json_encode([
            'success' => true,
            'insertados' => $insertados,
            'fallidos' => $fallidos,
            'mensaje' => "Se insertaron $insertados registros correctamente. $fallidos fallaron."
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'mensaje' => 'Error al cargar el archivo'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'mensaje' => 'Solicitud no válida'
    ]);
}
?>
