from pathlib import Path

# Папка, в которой находится сам скрипт
ROOT_DIR = Path(__file__).resolve().parent

# Итоговый файл
OUTPUT_FILE = ROOT_DIR / "merged_files.txt"

# Папки, которые нужно пропускать
EXCLUDED_DIRS = {
    ".git",
    ".idea",
    ".vscode",
    "__pycache__",
    "node_modules",
    "venv",
    ".venv",
    "dist",
    "build",
}

# Файлы, которые нужно пропускать
EXCLUDED_FILES = {
    "merged_files.txt",
}

# Разделитель между файлами
SEPARATOR = "=" * 80


def read_file(file_path: Path):
    """Пытается прочитать текстовый файл в разных кодировках."""

    encodings = ["utf-8", "utf-8-sig", "cp1251"]

    for encoding in encodings:
        try:
            return file_path.read_text(encoding=encoding)
        except UnicodeDecodeError:
            continue
        except Exception as error:
            print(f"Ошибка чтения {file_path}: {error}")
            return None

    # Если файл бинарный или не удалось прочитать
    return None


def merge_files():
    files = []

    # Рекурсивно обходим все файлы
    for file_path in ROOT_DIR.rglob("*"):

        if not file_path.is_file():
            continue

        # Проверяем исключённые папки
        if any(part in EXCLUDED_DIRS for part in file_path.parts):
            continue

        # Проверяем исключённые файлы
        if file_path.name in EXCLUDED_FILES:
            continue

        # Сам скрипт не включаем
        if file_path == Path(__file__).resolve():
            continue

        files.append(file_path)

    files.sort()

    print(f"Найдено файлов: {len(files)}")

    with OUTPUT_FILE.open("w", encoding="utf-8") as output:

        for file_path in files:

            content = read_file(file_path)

            # Пропускаем бинарные файлы
            if content is None:
                print(f"Пропущен (не текстовый): {file_path.relative_to(ROOT_DIR)}")
                continue

            relative_path = file_path.relative_to(ROOT_DIR)

            output.write("\n\n")
            output.write(SEPARATOR + "\n")
            output.write(f"ФАЙЛ: {relative_path}\n")
            output.write(SEPARATOR + "\n\n")
            output.write(content)
            output.write("\n")

            print(f"Добавлен: {relative_path}")

    print("\nГотово!")
    print(f"Результат сохранён в: {OUTPUT_FILE}")


if __name__ == "__main__":
    merge_files()