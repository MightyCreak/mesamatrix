/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014 Romain "Creak" Failliot.
 * Copyright (C) 2026 Andrew Gigena.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

"use strict";

function fillZeros(number, size) {
    var absNum = String(Math.abs(number));
    var numZeros = size - absNum.length;
    var res = "";
    if (number < 0)
        res = "-";
    res += Array(numZeros + 1).join("0") + absNum;
    return res;
}

function getRelativeDate(text) {
    const MINS_IN_HOUR = 60;
    const MINS_IN_DAY = 1440;       // 60 * 24
    const MINS_IN_WEEK = 10080;     // 60 * 24 * 7
    const MINS_IN_MONTH = 43200;    // 60 * 24 * 30

    var eventMs = Date.parse(text);
    if (isNaN(eventMs))
        return String(text);
    var relTimeInMin = (Date.now() - eventMs) / 60000;

    if (relTimeInMin < 5)               // Less than 5 minutes ago
        return "just now";

    if (relTimeInMin < MINS_IN_HOUR) {
        var numMins = Math.round(relTimeInMin);
        return numMins + " " + (numMins == 1 ? "minute" : "minutes");
    }

    if (relTimeInMin < MINS_IN_DAY) {
        var numHours = Math.round(relTimeInMin / MINS_IN_HOUR);
        return numHours + " " + (numHours == 1 ? "hour" : "hours");
    }

    if (relTimeInMin < MINS_IN_WEEK) {
        var numDays = Math.round(relTimeInMin / MINS_IN_DAY);
        return numDays + " " + (numDays == 1 ? "day" : "days");
    }

    if (relTimeInMin < MINS_IN_MONTH) {
        var numWeeks = Math.round(relTimeInMin / MINS_IN_WEEK);
        return numWeeks + " " + (numWeeks == 1 ? "week" : "weeks");
    }

    if (relTimeInMin < MINS_IN_MONTH * 3) {
        var numMonths = Math.round(relTimeInMin / MINS_IN_MONTH);
        return numMonths + " " + (numMonths == 1 ? "month" : "months");
    }

    var d = new Date(eventMs);
    return String(d.getUTCFullYear()) + "-" + fillZeros(d.getUTCMonth() + 1, 2) + "-" + fillZeros(d.getUTCDate(), 2);
}

function parametricBlend(t) {
    const sqt = Math.pow(t, 2);
    return sqt / (2.0 * (sqt - t) + 1.0);
}

function manageDates() {
    // Adjust the opacity of date text based on age: fades out old dates on purpose.
    const timeConst = 31536000; // A year in seconds
    var nowSeconds = Math.floor(Date.now() / 1000);
    document.querySelectorAll('span[data-timestamp]').forEach(function (el) {
        var timeDiff = nowSeconds - Number(el.dataset.timestamp);
        var opacity = 1.0 - parametricBlend(Math.min(timeDiff, timeConst) / timeConst);
        el.style.opacity = opacity;
    });
}

document.addEventListener('DOMContentLoaded', manageDates);