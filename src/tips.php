<?php
require 'config.php';

function getAITips($user_id){
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM ai_tips WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// Optionally, add tips
function addTip($user_id, $title, $desc){
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO ai_tips (user_id,title,description) VALUES (?,?,?)");
    $stmt->execute([$user_id,$title,$desc]);
}
