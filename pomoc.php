<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $categories = [];
    try {
        $sql = "SELECT string_techniczna FROM Kategorie_problemow";
        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['string_techniczna'];
            }
            echo json_encode($categories);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Błąd serwera podczas pobierania kategorii: ' . $conn->error]);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Wystąpił błąd: ' . $e->getMessage()]);
    } finally {
        $conn->close();
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categoryName = $_POST['category'] ?? '';
    $email = $_POST['email'] ?? '';
    $description = $_POST['description'] ?? '';

    if (empty($categoryName) || empty($email) || empty($description)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Wszystkie pola są wymagane.']);
        exit;
    }

    try {
        // Sprawdzenie ID kategorii
        $stmt = $conn->prepare("SELECT id FROM Kategorie_problemow WHERE string_techniczna = ?");
        $stmt->bind_param("s", $categoryName);
        $stmt->execute();
        $result = $stmt->get_result();
        $categoryRow = $result->fetch_assoc();
        $stmt->close();

        if (!$categoryRow) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Wybrana kategoria nie istnieje.']);
            exit;
        }

        $categoryId = $categoryRow['id'];

        // Wstawienie zgłoszenia
        $stmt = $conn->prepare("INSERT INTO Zgloszenia (kat_problemu, email, opis, data_zgloszenia) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iss", $categoryId, $email, $description);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Zgłoszenie zostało wysłane pomyślnie.']);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Błąd zapisu do bazy: ' . $stmt->error]);
        }

        $stmt->close();

    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Błąd serwera: ' . $e->getMessage()]);
    } finally {
        $conn->close();
    }

} else {
    http_response_code(405);
    echo json_encode(['error' => 'Metoda niedozwolona.']);
}
