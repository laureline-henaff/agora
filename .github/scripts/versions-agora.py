"""Prépare les mises à jour Docker et signale les nouvelles versions des actions."""
import argparse
import pathlib
import re
import subprocess

DOCKERFILE = pathlib.Path("docker/php/Dockerfile")
COMPOSE = pathlib.Path("docker-compose.yml")
WORKFLOW = pathlib.Path(".github/workflows/migrations.yml")
PHP_IMAGE = re.compile(r"(?m)^(FROM php:)(\d+\.\d+(?:\.\d+)?)(-cli)(?=\s|$)")
MYSQL_IMAGE = re.compile(r"(?m)^(\s+image: mysql:)(\d+\.\d+(?:\.\d+)?)(?=\s|$)")
ACTION = re.compile(r"(?m)^(\s*-\s+uses:\s+)([\w.-]+/[\w.-]+)@v(\d+)(?=\s|$)")


def run(*command):
    return subprocess.check_output(command, text=True).strip()


def version(value):
    parts = tuple(map(int, value.split(".")))
    return parts + (0,) * (3 - len(parts))


def refresh_image(path, pattern, image, variant, command, output_pattern, kept_parts):
    current_text = path.read_text()
    references = list(pattern.finditer(current_text))
    if not references or len({match[2] for match in references}) != 1:
        raise SystemExit(f"Références {image} absentes ou incohérentes dans {path}.")
    current = references[0][2]
    series = ".".join(current.split(".")[:kept_parts])
    output = run("docker", "run", "--rm", "--pull", "always",
                 "--entrypoint", command[0], f"{image}:{series}{variant}", *command[1:])
    resolved = re.search(output_pattern, output)
    if not resolved or not resolved[1].startswith(series + "."):
        raise SystemExit(f"Version inattendue pour {image}:{series}{variant} : {output}")
    candidate = resolved[1]
    if version(candidate) <= version(current) and len(current.split(".")) == 3:
        return
    if version(candidate) < version(current):
        return
    run("docker", "buildx", "imagetools", "inspect", f"{image}:{candidate}{variant}")
    path.write_text(pattern.sub(lambda match: match[1] + candidate + (match[3] if variant else ""), current_text))
    print(f"{image} : {current} → {candidate}")


def action_updates(output):
    workflow = WORKFLOW.read_text()
    releases = {}
    updates = {}
    for match in ACTION.finditer(workflow):
        repo, current = match[2], int(match[3])
        if repo not in releases:
            tag = run("gh", "api", f"repos/{repo}/releases/latest", "--jq", ".tag_name")
            stable = re.fullmatch(r"v?(\d+)(?:\.\d+){0,2}", tag)
            if not stable:
                raise SystemExit(f"Version stable inattendue pour {repo} : {tag}")
            releases[repo] = int(stable[1])
        latest = releases[repo]
        if latest > current:
            updates[(repo, current)] = latest

    lines = [f"- {repo} : v{current} → v{latest}" for (repo, current), latest in updates.items()]
    output.write_text("\n".join(lines) + "\n" if lines else "")
    return ACTION.sub(
        lambda match: match[0] if (match[2], int(match[3])) not in updates
        else f"{match[1]}{match[2]}@v{updates[(match[2], int(match[3]))]}",
        workflow,
    )


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--actions-report", type=pathlib.Path, required=True)
    parser.add_argument("--actions-candidate", type=pathlib.Path, required=True)
    args = parser.parse_args()
    refresh_image(DOCKERFILE, PHP_IMAGE, "php", "-cli",
                  ("php", "-r", "echo PHP_VERSION;"), r"^(\d+\.\d+\.\d+)$", 1)
    refresh_image(COMPOSE, MYSQL_IMAGE, "mysql", "",
                  ("mysqld", "--version"), r"\bVer (\d+\.\d+\.\d+)\b", 2)
    args.actions_candidate.write_text(action_updates(args.actions_report))


if __name__ == "__main__":
    main()
