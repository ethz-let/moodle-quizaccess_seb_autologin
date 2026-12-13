# Exam portal example (Python, FastAPI, Microsoft Entra ID) for quizaccess_seb_autologin mode 2.
#
# SEB_DELIVERY=link   (default) redirect to the sebs:// launch link from Moodle; the quiz Config Key stays valid.
# SEB_DELIVERY=config stream the per-student .seb file; only for quizzes using the SEB client configuration.
#
# The Entra ID login (for example with MSAL or Authlib) must store the claims in request.session["user"].
# Add SessionMiddleware to the app.
#
# Copyright (C) 2026 Nexterday (https://github.com/nexterday)
# License: GNU General Public License v3.0 or later (GPL-3.0-or-later)
# Use at your own risk.

import os
import secrets
import time

import httpx
from fastapi import Depends, FastAPI, HTTPException, Request
from fastapi.responses import RedirectResponse, Response

app = FastAPI()
MOODLE_URL = os.environ["MOODLE_URL"]
MOODLE_WS_TOKEN = os.environ["MOODLE_WS_TOKEN"]
SEB_DELIVERY = os.environ.get("SEB_DELIVERY", "link")

# One-time tokens for the config delivery. Use a shared store (Redis) with several workers.
launch_tokens: dict[str, dict] = {}


def get_entra_user(request: Request) -> dict:
    user = request.session.get("user")
    if not user:
        raise HTTPException(status_code=401, detail="Not authenticated with Entra ID")
    return user


async def get_seb_launch(cmid: int, username: str, ipaddress: str) -> dict:
    payload = {
        "wstoken": MOODLE_WS_TOKEN,
        "wsfunction": "quizaccess_seb_autologin_get_seb_config",
        "moodlewsrestformat": "json",
        "cmid": cmid,
        "username": username,
        "ipaddress": ipaddress or "",
    }
    async with httpx.AsyncClient(timeout=10.0) as client:
        resp = await client.post(f"{MOODLE_URL}/webservice/rest/server.php", data=payload)
        resp.raise_for_status()
        data = resp.json()
    if "exception" in data:
        raise HTTPException(status_code=502, detail=data.get("message", "Moodle API error"))
    return data


def purge_tokens() -> None:
    now = time.time()
    for token in [t for t, e in launch_tokens.items() if e["expires_at"] < now]:
        launch_tokens.pop(token, None)


@app.get("/exam/{cmid}/launch")
async def launch_exam(cmid: int, request: Request, user: dict = Depends(get_entra_user)):
    if cmid < 1:
        raise HTTPException(status_code=400, detail="Invalid exam")
    username = user["preferred_username"].lower()
    clientip = request.client.host if request.client else ""

    if SEB_DELIVERY == "link":
        data = await get_seb_launch(cmid, username, clientip)
        if not data.get("launchurl"):
            raise HTTPException(status_code=409, detail="This exam needs the configuration file delivery")
        return RedirectResponse(url=data["launchurl"], status_code=303, headers={"Cache-Control": "no-store"})

    purge_tokens()
    token = secrets.token_urlsafe(24)
    launch_tokens[token] = {"cmid": cmid, "username": username, "ip": clientip, "expires_at": time.time() + 30}
    return RedirectResponse(url=f"sebs://{request.headers['host']}/seb-config/{token}", status_code=303)


@app.get("/seb-config/{token}")
async def serve_seb_config(token: str):
    entry = launch_tokens.pop(token, None)
    if not entry or time.time() > entry["expires_at"]:
        raise HTTPException(status_code=403, detail="Launch token invalid or expired")

    data = await get_seb_launch(entry["cmid"], entry["username"], entry["ip"])
    if not data.get("sebxml"):
        raise HTTPException(status_code=409, detail="Moodle returned no configuration file for this exam")

    return Response(
        content=data["sebxml"],
        media_type="application/seb",
        headers={
            "Content-Disposition": f'attachment; filename="exam-{entry["cmid"]}.seb"',
            "Cache-Control": "no-store, no-cache, must-revalidate",
        },
    )
