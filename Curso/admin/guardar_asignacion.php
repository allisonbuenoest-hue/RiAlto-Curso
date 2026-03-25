<?php
require_once "../conexion.php";

$curso_id = $_POST['curso_id'];
$usuarios = $_POST['usuarios'];

foreach($usuarios as $u){

$conn->query("INSERT INTO curso_estudiantes (curso_id,id_usuario)
VALUES ('$curso_id','$u')");

}

header("Location: cursos.php");
?>
