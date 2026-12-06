using System.Globalization;

namespace KagjanawKiosk.Matching;

/// <summary>Whether a punch reads as an arrival or a departure.</summary>
public enum PunchDirection
{
    TimeIn,
    TimeOut,
}

/// <summary>
/// The HRIS's office hours ("HH:mm"), as sent with each check-in, so the kiosk
/// can tell an employee whether a punch is a time-in or time-out. It applies
/// the rule the HRIS uses for a lone punch on the DTR (PunchAssigner):
/// before the midday boundary is the morning session, otherwise the
/// afternoon; within a session, before its midpoint is "in", otherwise "out".
/// </summary>
public sealed record OfficeHours(string AmStart, string AmEnd, string PmStart, string PmEnd)
{
    /// <summary>The HRIS's own default schedule, until the kiosk first hears from it.</summary>
    public static readonly OfficeHours Default = new("08:00", "12:00", "13:00", "17:00");

    public PunchDirection DirectionAt(TimeOnly time)
    {
        var minute = (time.Hour * 60) + time.Minute;
        var (amStart, amEnd, pmStart, pmEnd) = (Minutes(AmStart), Minutes(AmEnd), Minutes(PmStart), Minutes(PmEnd));
        var middayBoundary = (amEnd + pmStart) / 2;
        var sessionMidpoint = minute < middayBoundary ? (amStart + amEnd) / 2 : (pmStart + pmEnd) / 2;

        return minute < sessionMidpoint ? PunchDirection.TimeIn : PunchDirection.TimeOut;
    }

    /// <summary>Whether all four times can be read, so a bad answer from the HRIS is not used.</summary>
    public bool IsValid() =>
        new[] { AmStart, AmEnd, PmStart, PmEnd }.All(value => TryMinutes(value, out _));

    private static int Minutes(string time) => TryMinutes(time, out var minutes) ? minutes : 0;

    private static bool TryMinutes(string? time, out int minutes)
    {
        minutes = 0;

        if (!TimeOnly.TryParseExact(time, ["H:mm", "H:mm:ss"], CultureInfo.InvariantCulture, DateTimeStyles.None, out var parsed))
        {
            return false;
        }

        minutes = (parsed.Hour * 60) + parsed.Minute;

        return true;
    }
}
