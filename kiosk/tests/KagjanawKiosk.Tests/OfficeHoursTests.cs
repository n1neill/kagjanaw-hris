using KagjanawKiosk.Matching;

namespace KagjanawKiosk.Tests;

public class OfficeHoursTests
{
    [Theory]
    [InlineData("07:30", PunchDirection.TimeIn)]
    [InlineData("08:00", PunchDirection.TimeIn)]
    [InlineData("09:59", PunchDirection.TimeIn)]
    [InlineData("10:00", PunchDirection.TimeOut)]
    [InlineData("12:05", PunchDirection.TimeOut)]
    [InlineData("12:29", PunchDirection.TimeOut)]
    [InlineData("12:30", PunchDirection.TimeIn)]
    [InlineData("13:00", PunchDirection.TimeIn)]
    [InlineData("14:59", PunchDirection.TimeIn)]
    [InlineData("15:00", PunchDirection.TimeOut)]
    [InlineData("17:30", PunchDirection.TimeOut)]
    public void Labels_a_punch_like_the_hris_reads_a_lone_punch(string time, PunchDirection expected)
    {
        Assert.Equal(expected, OfficeHours.Default.DirectionAt(TimeOnly.Parse(time)));
    }

    [Theory]
    [InlineData("09:29", PunchDirection.TimeIn)]
    [InlineData("09:30", PunchDirection.TimeOut)]
    [InlineData("11:59", PunchDirection.TimeOut)]
    [InlineData("12:00", PunchDirection.TimeIn)]
    [InlineData("14:29", PunchDirection.TimeIn)]
    [InlineData("14:30", PunchDirection.TimeOut)]
    public void Follows_the_hris_office_hours(string time, PunchDirection expected)
    {
        var hours = new OfficeHours("07:30", "11:30", "12:30", "16:30");

        Assert.Equal(expected, hours.DirectionAt(TimeOnly.Parse(time)));
    }

    [Fact]
    public void Rejects_times_it_cannot_read()
    {
        Assert.True(new OfficeHours("8:00", "12:00", "13:00:00", "17:00").IsValid());
        Assert.False(new OfficeHours("08:00", "noon", "13:00", "17:00").IsValid());
    }
}
