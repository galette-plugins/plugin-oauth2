#!/bin/bash

#
# This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
# SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
# SPDX-License-Identifier: GPL-3.0-or-later
#

set -euo pipefail

CONSOLE="${GALETTE_PATH:-../../..}/bin/console"

php "$CONSOLE" oauth:import-plugin --file="$PWD/tests/config/config.yml"
